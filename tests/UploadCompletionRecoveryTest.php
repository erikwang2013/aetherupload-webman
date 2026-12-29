<?php

namespace AetherUpload\Tests;

use AetherUpload\Adapter\Webman\WebmanAdapter;
use AetherUpload\Contract\RedisInterface;
use AetherUpload\Runtime;
use AetherUpload\Storage\LocalStorage;
use AetherUpload\Storage\Storage;
use AetherUpload\Storage\StorageInterface;
use AetherUpload\Tests\Support\TestState;
use AetherUpload\Tests\Support\UploadFixtures;
use PHPUnit\Framework\TestCase;
use Webman\Http\Request;

/**
 * 最后一块的收尾语义：幂等重试、瞬时故障保留进度、秒传索引写失败不拖垮上传。
 */
class UploadCompletionRecoveryTest extends TestCase
{
    use UploadFixtures;

    private const PREFIX = 'plugin.erikwang2013.aetherupload-webman.app';

    protected function setUp(): void
    {
        TestState::reset();
        TestState::normalizeConfig();
        TestState::resetConfigMapper();
        mkdir(TestState::$basePath, 0777, true);
        $this->createDirs();
    }

    protected function tearDown(): void
    {
        Storage::reset();
        Runtime::bind(new WebmanAdapter());
        remove_dir(TestState::$basePath);
    }

    /** preprocess 建出 .part 与 header，返回响应体 */
    private function preprocessUpload(string $content, string $hash): array
    {
        $body = $this->decoded($this->runPreprocess($this->preprocessRequest([
            'resource_name' => 'a.gif',
            'resource_size' => (string)strlen($content),
            'resource_hash' => $hash,
        ])));

        $this->assertSame(0, $body['error'], 'preprocess 失败: ' . var_export($body['error'] ?? null, true));

        return $body;
    }

    private function saveChunkWith(array $pre, string $content, string $hash, ?object $chunk = null): object
    {
        $request = new Request([
            'chunk_total'            => '1',
            'chunk_index'            => '1',
            'resource_temp_basename' => $pre['resourceTempBaseName'],
            'resource_ext'           => $pre['resourceExt'],
            'group_subdir'           => $pre['groupSubDir'],
            'group'                  => 'file',
            'resource_hash'          => $hash,
        ], ['resource_chunk' => $chunk ?: $this->chunkObject($content)]);

        TestState::$request = $request;

        return (new \AetherUpload\UploadController())->saveChunk();
    }

    /**
     * 最后一块已完成、但响应在网络中丢失：客户端重发同一块必须返回同一个 savedPath，而不是 invalid_operation。
     */
    public function testRetryOfFinalChunkAfterCompletedUploadReturnsSavedPath(): void
    {
        $gif = $this->gifContent();
        $hash = md5($gif);
        $pre = $this->preprocessUpload($gif, $hash);

        $first = $this->decoded($this->saveChunkWith($pre, $gif, $hash));
        $this->assertSame(0, $first['error']);
        $this->assertNotEmpty($first['savedPath']);

        $retry = $this->decoded($this->saveChunkWith($pre, $gif, $hash));

        $this->assertSame(0, $retry['error'], '已完成上传的最后一块重试必须幂等成功，而不是报 invalid_operation');
        $this->assertSame($first['savedPath'], $retry['savedPath']);
    }

    /** 反向断言：宽松模式下没有 hash 可定位成品，重试最后一块仍按 invalid_operation 处理 */
    public function testRetryOfFinalChunkInLaxModeStillReturnsInvalidOperation(): void
    {
        TestState::set(self::PREFIX . '.lax_mode', true);
        TestState::resetConfigMapper();

        $gif = $this->gifContent();
        $pre = $this->preprocessUpload($gif, '');

        $first = $this->decoded($this->saveChunkWith($pre, $gif, ''));
        $this->assertSame(0, $first['error']);

        $retry = $this->decoded($this->saveChunkWith($pre, $gif, ''));

        $this->assertSame('invalid_operation', $retry['error']);
    }

    /**
     * 收尾阶段存储失败（rename_resource_fail）不得销毁已上传的分块：
     * .part 与 header 保留，客户端重发最后一块时不重复追加、直接重新收尾。
     */
    public function testFinalizeStorageFailureKeepsProgressAndRetrySucceeds(): void
    {
        $gif = $this->gifContent();
        $hash = md5($gif);

        $real = new LocalStorage();
        $driver = new class($real) implements StorageInterface {
            public bool $failPublish = true;

            /** @var LocalStorage */
            private $real;

            public function __construct($real)
            {
                $this->real = $real;
            }

            public function publish(string $localPath, string $groupDir, string $groupSubDir, string $name): void
            {
                if ( $this->failPublish ) {
                    $this->failPublish = false;
                    throw new \Exception(Runtime::trans('rename_resource_fail'));
                }

                $this->real->publish($localPath, $groupDir, $groupSubDir, $name);
            }

            public function exists(string $groupDir, string $groupSubDir, string $name): bool
            {
                return $this->real->exists($groupDir, $groupSubDir, $name);
            }

            public function delete(string $groupDir, string $groupSubDir, string $name): bool
            {
                return $this->real->delete($groupDir, $groupSubDir, $name);
            }

            public function url(string $groupDir, string $groupSubDir, string $name, array $responseParams = []): ?string
            {
                return null;
            }
        };
        Storage::inject($driver);

        $pre = $this->preprocessUpload($gif, $hash);
        $tempBase = $pre['resourceTempBaseName'];
        $partPath = $this->partPath($tempBase);

        $failed = $this->decoded($this->saveChunkWith($pre, $gif, $hash));
        $this->assertSame('rename_resource_fail', $failed['error']);
        $this->assertFileExists($partPath, '收尾存储失败不得删除已上传的分块');
        $this->assertFileExists($this->headerPath($tempBase), '收尾存储失败不得删除 header');

        $retry = $this->decoded($this->saveChunkWith($pre, $gif, $hash));
        $this->assertSame(0, $retry['error'], '重发最后一块应只重跑收尾而不是报错');
        $this->assertSame('file_' . $pre['groupSubDir'] . '_' . $hash . '.gif', $retry['savedPath']);
        $this->assertSame($gif, file_get_contents($this->uploadDir($pre['groupSubDir']) . '/' . $hash . '.gif'));
        $this->assertFileDoesNotExist($partPath);
        $this->assertFileDoesNotExist($this->headerPath($tempBase));
    }

    /**
     * 秒传索引写入失败（Redis 不可用）不得让已经落盘成功的上传返回错误。
     */
    public function testRedisWriteFailureDoesNotFailCompletedUpload(): void
    {
        TestState::set(self::PREFIX . '.instant_completion', true);
        TestState::resetConfigMapper();

        $throwingRedis = new class implements RedisInterface {
            public function exists(string $key) { return 0; }
            public function hexists(string $key, string $field) { return 0; }
            public function get(string $key) { return null; }
            public function hget(string $key, string $field) { return null; }
            public function setex(string $key, int $seconds, string $value) { throw new \RuntimeException('redis down'); }
            public function del(string $key) { return 0; }
            public function hdel(string $key, string $field) { return 0; }
            public function keys(string $pattern): array { return []; }
        };

        Runtime::bind(new class($throwingRedis) extends WebmanAdapter {
            /** @var RedisInterface */
            private $throwingRedis;

            public function __construct($throwingRedis)
            {
                $this->throwingRedis = $throwingRedis;
            }

            public function redis(): RedisInterface
            {
                return $this->throwingRedis;
            }
        });

        $gif = $this->gifContent();
        $hash = md5($gif);
        $pre = $this->preprocessUpload($gif, $hash);

        $logFile = TestState::$basePath . '/error.log';
        $previousLog = ini_get('error_log');
        ini_set('error_log', $logFile);

        try {
            $body = $this->decoded($this->saveChunkWith($pre, $gif, $hash));
        } finally {
            ini_set('error_log', $previousLog === false ? '' : $previousLog);
        }

        $this->assertSame(0, $body['error'], '秒传索引写失败不得把已落盘的上传报成失败');
        $this->assertStringContainsString('写秒传索引失败', (string)@file_get_contents($logFile), '写失败应记日志而不是吞掉');
        $this->assertSame('file_' . $pre['groupSubDir'] . '_' . $hash . '.gif', $body['savedPath']);
        $this->assertFileExists($this->uploadDir($pre['groupSubDir']) . '/' . $hash . '.gif');
        $this->assertSame([], TestState::$redisStrings);
    }
}
