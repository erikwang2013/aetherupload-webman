<?php

namespace AetherUpload\Tests;

use AetherUpload\Console\ListGroupsRunner;
use AetherUpload\Tests\Support\TestState;
use PHPUnit\Framework\TestCase;

/**
 * aetherupload:groups 的目录补齐回归测试。
 *
 * 旧实现只在 root_dir 整体缺失时 mkdir(root/_header, recursive)，root_dir 已存在但 _header
 * 缺失时永远不会补建 _header；随后 preprocess 写 header 失败，上传全部失败。
 */
class ListGroupsRunnerTest extends TestCase
{
    private const ROOT_DIR = 'storage/app/aetherupload';

    protected function setUp(): void
    {
        TestState::reset();
        TestState::normalizeConfig();
        TestState::resetConfigMapper();
        mkdir(TestState::$basePath, 0777, true);
    }

    protected function tearDown(): void
    {
        remove_dir(TestState::$basePath);
    }

    public function testRunCreatesMissingHeaderDirectoryWhenRootAlreadyExists(): void
    {
        $root = TestState::$basePath . '/' . self::ROOT_DIR;
        mkdir($root . '/file', 0755, true);

        $lines = [];
        $exitCode = (new ListGroupsRunner())->run(function ($line) use (&$lines) {
            $lines[] = $line;
        });
        $output = implode("\n", $lines);

        $this->assertSame(0, $exitCode, $output);
        $this->assertDirectoryExists($root . '/_header', 'root_dir 已存在时也必须补齐缺失的 _header');
        $this->assertStringContainsString('Group-Directory List:', $output);
        $this->assertStringContainsString('file - ' . $root . '/file', $output);
    }

    public function testRunCreatesRootHeaderAndGroupDirectoriesFromScratch(): void
    {
        $root = TestState::$basePath . '/' . self::ROOT_DIR;

        $lines = [];
        $exitCode = (new ListGroupsRunner())->run(function ($line) use (&$lines) {
            $lines[] = $line;
        });
        $output = implode("\n", $lines);

        $this->assertSame(0, $exitCode, $output);
        $this->assertDirectoryExists($root);
        $this->assertDirectoryExists($root . '/_header');
        $this->assertDirectoryExists($root . '/file');
        $this->assertStringContainsString('Root directory "' . $root . '" has been created.', $output);
    }
}
