<?php

namespace AetherUpload\Tests;

use AetherUpload\Install;
use AetherUpload\Tests\Support\TestState;
use PHPUnit\Framework\TestCase;

class InstallTest extends TestCase
{
    protected function setUp(): void
    {
        TestState::reset();
    }

    protected function tearDown(): void
    {
        remove_dir(TestState::$basePath);
    }

    public function testInstallCreatesStorageDirectoriesAndCopiesAssets()
    {
        Install::install();

        $base = TestState::$basePath;
        $this->assertDirectoryExists($base . '/storage/app/aetherupload/file');
        $this->assertDirectoryExists($base . '/storage/app/aetherupload/_header');

        $this->assertDirectoryExists($base . '/config/plugin/erikwang2013/aetherupload-webman');
        $this->assertFileExists($base . '/config/plugin/erikwang2013/aetherupload-webman/route.php');

        $this->assertDirectoryExists($base . '/public/vendor/aetherupload/js');
        $this->assertFileExists($base . '/public/vendor/aetherupload/js/aetherupload-all.js');
        $this->assertFileExists($base . '/public/vendor/aetherupload/js/pet-expressions/smile.svg');

        $this->assertDirectoryExists($base . '/app/command');
        $this->assertFileExists($base . '/app/command/AetherUploadCleanUpDirectory.php');

        $this->assertDirectoryExists($base . '/resource/translations/aetherupload');
        $this->assertFileExists($base . '/resource/translations/aetherupload/zh/messages.php');
    }

    public function testInstallIsIdempotent()
    {
        Install::install();
        Install::install();

        $base = TestState::$basePath;
        $this->assertDirectoryExists($base . '/storage/app/aetherupload/file');
        $this->assertFileExists($base . '/config/plugin/erikwang2013/aetherupload-webman/route.php');
    }

    public function testUninstallRemovesCopiedDirectories()
    {
        Install::install();
        Install::uninstall();

        $base = TestState::$basePath;
        $this->assertDirectoryDoesNotExist($base . '/config/plugin/erikwang2013/aetherupload-webman');
        $this->assertDirectoryDoesNotExist($base . '/public/vendor/aetherupload/js');
        $this->assertDirectoryDoesNotExist($base . '/resource/translations/aetherupload');

        // app/command 是宿主共享目录：只删本插件复制进去的三个命令文件，目录本身保留
        $this->assertDirectoryExists($base . '/app/command');
        $this->assertFileDoesNotExist($base . '/app/command/AetherUploadListGroups.php');
        $this->assertFileDoesNotExist($base . '/app/command/AetherUploadBuildRedisHashes.php');
        $this->assertFileDoesNotExist($base . '/app/command/AetherUploadCleanUpDirectory.php');

        // uninstall must not touch storage directories
        $this->assertDirectoryExists($base . '/storage/app/aetherupload/file');
    }

    /** 守护：app/command 是宿主的共享目录，卸载插件不得删掉用户自己的命令 */
    public function testUninstallPreservesHostOwnCommandsInSharedAppCommandDirectory()
    {
        $base = TestState::$basePath;
        mkdir($base . '/app/command', 0777, true);
        file_put_contents($base . '/app/command/MyOwnCommand.php', '<?php // user command');

        Install::install();
        Install::uninstall();

        $this->assertFileExists(
            $base . '/app/command/MyOwnCommand.php',
            '卸载插件把宿主自己的命令文件一起删了'
        );
        $this->assertFileDoesNotExist($base . '/app/command/AetherUploadListGroups.php');
    }
}
