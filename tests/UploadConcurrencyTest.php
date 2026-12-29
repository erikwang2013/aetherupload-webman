<?php

namespace AetherUpload\Tests;

use AetherUpload\Tests\Support\TestState;
use AetherUpload\Tests\Support\UploadFixtures;
use PHPUnit\Framework\TestCase;

/**
 * 同一块的两个并发请求（客户端超时重试与原请求重叠）只能被追加一次。
 * 用两个独立 PHP 进程 + 就绪/放行屏障模拟真实并发，证明「读 chunkIndex → 校验 → 追加 → 写 chunkIndex」
 * 整段被串行化。
 */
class UploadConcurrencyTest extends TestCase
{
    use UploadFixtures;

    private const TEMP_BASE = 'racebase123';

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
        remove_dir(TestState::$basePath);
    }

    /**
     * @return array{0:resource,1:array<int,resource>}
     */
    private function spawnChild(string $script, string $readyFile, string $chunkFile, string $goFile, string $hash, string $subDir): array
    {
        $cmd = [
            PHP_BINARY,
            $script,
            TestState::$basePath,
            $subDir,
            $chunkFile,
            $hash,
            $readyFile,
            $goFile,
        ];
        $descriptors = [
            0 => ['file', '/dev/null', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = proc_open($cmd, $descriptors, $pipes);
        $this->assertIsResource($proc, '无法启动并发子进程: ' . implode(' ', $cmd));

        return [$proc, $pipes];
    }

    private function childScript(): string
    {
        $repo = dirname(__DIR__);

        return '<?php' . "\n"
            . 'require ' . var_export($repo . '/vendor/autoload.php', true) . ';' . "\n"
            . 'require ' . var_export($repo . '/tests/bootstrap.php', true) . ';' . "\n"
            . <<<'PHP'
use AetherUpload\Tests\Support\TestState;
use AetherUpload\UploadController;

$basePath  = $argv[1];
$subDir    = $argv[2];
$chunkFile = $argv[3];
$hash      = $argv[4];
$readyFile = $argv[5];
$goFile    = $argv[6];

TestState::$basePath = $basePath;
TestState::normalizeConfig();
TestState::resetConfigMapper();

$chunk = new class($chunkFile) {
    private $path;

    public function __construct($path)
    {
        $this->path = $path;
    }

    public function isValid(): bool
    {
        return true;
    }

    public function getRealPath(): string
    {
        return $this->path;
    }
};

TestState::$request = new \Webman\Http\Request([
    'chunk_total'            => '2',
    'chunk_index'            => '1',
    'resource_temp_basename' => 'racebase123',
    'resource_ext'           => 'gif',
    'group_subdir'           => $subDir,
    'group'                  => 'file',
    'resource_hash'          => $hash,
], ['resource_chunk' => $chunk]);

touch($readyFile);

$deadline = microtime(true) + 30;
while ( ! file_exists($goFile) ) {
    if ( microtime(true) > $deadline ) {
        fwrite(STDERR, "timeout waiting for go file\n");
        exit(2);
    }
    usleep(100);
}

$response = (new UploadController())->saveChunk();
echo $response->getBody();
PHP;
    }

    public function testConcurrentDuplicateChunkIsAppendedOnlyOnce(): void
    {
        $full = $this->gifContent(str_repeat('A', 17 * 1024 * 1024));
        $split = 16 * 1024 * 1024;
        $chunk1 = substr($full, 0, $split);
        $chunk2 = substr($full, $split);
        $hash = md5($full);

        file_put_contents($this->partPath(self::TEMP_BASE), '');
        file_put_contents($this->headerPath(self::TEMP_BASE), '0');

        $chunk1File = TestState::$basePath . '/chunk1.bin';
        file_put_contents($chunk1File, $chunk1);

        $script = TestState::$basePath . '/race_child.php';
        file_put_contents($script, $this->childScript());

        $ready1 = TestState::$basePath . '/ready1';
        $ready2 = TestState::$basePath . '/ready2';
        $go = TestState::$basePath . '/go';

        [$proc1, $pipes1] = $this->spawnChild($script, $ready1, $chunk1File, $go, $hash, $this->subDir());
        [$proc2, $pipes2] = $this->spawnChild($script, $ready2, $chunk1File, $go, $hash, $this->subDir());

        $deadline = microtime(true) + 30;
        while ( (! file_exists($ready1) || ! file_exists($ready2)) && microtime(true) < $deadline ) {
            usleep(1000);
        }
        $this->assertFileExists($ready1, '子进程 1 未就绪');
        $this->assertFileExists($ready2, '子进程 2 未就绪');

        touch($go);

        $outputs = [];
        foreach ( [[$proc1, $pipes1], [$proc2, $pipes2]] as $pair ) {
            list($proc, $pipes) = $pair;
            $stdout = stream_get_contents($pipes[1]);
            $stderr = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            $outputs[] = ['code' => $code, 'stdout' => $stdout, 'stderr' => $stderr];
        }

        foreach ( $outputs as $i => $out ) {
            $this->assertSame(0, $out['code'], '子进程 ' . ($i + 1) . ' 退出码非 0：' . $out['stderr']);
            $decoded = json_decode($out['stdout'], true);
            $this->assertIsArray($decoded, '子进程 ' . ($i + 1) . ' 返回非 JSON：' . $out['stdout']);
            $this->assertSame(0, $decoded['error'], '子进程 ' . ($i + 1) . ' saveChunk 报错：' . $out['stdout']);
        }

        $resp = $this->runSaveChunk($this->saveChunkRequest([
            'chunk_total'            => '2',
            'chunk_index'            => '2',
            'resource_temp_basename' => self::TEMP_BASE,
            'resource_ext'           => 'gif',
            'group_subdir'           => $this->subDir(),
            'resource_hash'          => $hash,
        ], $this->chunkObject($chunk2)));
        $body = $this->decoded($resp);

        $this->assertSame(0, $body['error'], '并发重复的同一分块被追加了多次，导致最终 md5 不匹配：' . var_export($body['error'], true));
        $this->assertSame('file_' . $this->subDir() . '_' . $hash . '.gif', $body['savedPath']);
        $completePath = $this->uploadDir() . '/' . $hash . '.gif';
        $this->assertFileExists($completePath);
        $this->assertSame(strlen($full), filesize($completePath));
        $this->assertSame($hash, md5_file($completePath));
    }
}
