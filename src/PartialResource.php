<?php

namespace AetherUpload;

use AetherUpload\Storage\Storage;

class PartialResource
{
    public $tempName;
    public $group;
    public $groupDir;
    public $groupSubDir;
    public $header;
    public $path;
    public $realPath;
    public $maxSize;
    public $allowedExtensions;
    public $forbiddenExtensions;

    public function __construct($tempBaseName, $extension, $groupSubDir)
    {
        // 快照 group 配置：webman 单进程内请求交错会覆盖 ConfigMapper 单例，
        // 校验与路径必须基于本请求自己的配置，不能滞后读取单例
        $this->group = ConfigMapper::get('group');
        $this->groupDir = ConfigMapper::get('group_dir');
        $this->maxSize = ConfigMapper::get('resource_maxsize');
        $this->allowedExtensions = ConfigMapper::get('resource_extensions');
        $this->forbiddenExtensions = ConfigMapper::get('forbidden_extensions');
        $this->tempName = Util::getFileName($tempBaseName, $extension);
        $this->groupSubDir = $groupSubDir;
        $this->path = $this->getPath();
        $this->realPath = $this->getRealPath();
        $this->header = new Header($tempBaseName);
    }

    public function create()
    {
        if ( $this->createGroupSubDir() === false ) {
            throw new \Exception(Runtime::trans('create_subfolder_fail'));
        }

        if ( file_put_contents($this->realPath, '', false) === false ) {
            throw new \Exception(Runtime::trans('create_resource_fail'));
        }

    }

    public function append($chunkRealPath)
    {
        $handle = @fopen($chunkRealPath, 'rb');

        if ( $handle === false ) {
            throw new \Exception(Runtime::trans('upload_error'));
        }

        $target = @fopen($this->realPath, 'ab');

        if ( $target === false ) {
            fclose($handle);
            throw new \Exception(Runtime::trans('write_resource_fail'));
        }

        flock($target, LOCK_EX);
        $copied = stream_copy_to_stream($handle, $target);
        flock($target, LOCK_UN);

        fclose($target);
        fclose($handle);

        if ( $copied === false ) {
            throw new \Exception(Runtime::trans('write_resource_fail'));
        }
    }

    public function delete()
    {
        if ( unlink($this->realPath) === false ) {
            throw new \Exception(Runtime::trans('delete_resource_fail'));
        }

        return true;
    }

    public function cleanup()
    {
        @unlink($this->realPath);

        if ( $this->header->exists() ) {
            try {
                unset($this->chunkIndex);
            } catch ( \Exception $e ) {
                // 清理失败不应掩盖原始异常
            }
        }
    }

    public function rename($completeName)
    {
        // 去重/落地语义在 driver 内（LocalStorage = 旧的 file_exists→delete/rename 逻辑原样搬入）
        Storage::driver()->publish($this->realPath, $this->groupDir, $this->groupSubDir, $completeName);
    }

    public function filterBySize($resourceSize)
    {
        $maxSize = (int)$this->maxSize;

        if ( (int)$resourceSize <= 0 || ((int)$resourceSize > $maxSize && $maxSize !== 0) ) {
            throw new \Exception(Runtime::trans('invalid_resource_size'));
        }

    }

    public function filterByExtension($resourceExt)
    {
        if ( ! $this->isExtensionAllowed($resourceExt) ) {
            throw new \Exception(Runtime::trans('invalid_resource_type'));
        }
    }

    private function isExtensionAllowed($resourceExt)
    {
        return ! empty($resourceExt)
            && (empty($this->allowedExtensions) || in_array($resourceExt, $this->allowedExtensions, true))
            && ! in_array($resourceExt, $this->forbiddenExtensions, true);
    }

    public function checkSize()
    {
        // 同一请求内 filesize() 会命中 stat 缓存，append 后必须清缓存才能读到真实最终大小
        clearstatcache(true, $this->realPath);

        $this->filterBySize(filesize($this->realPath));
    }

    public function checkMimeType()
    {
        // 一个 MIME 可能对应多个扩展名（image/jpeg → jpg/jpeg），只要其中任意一个被白名单放行即可
        $extensions = MimeType::searchAll(mime_content_type($this->realPath));

        if ( $extensions === [] ) {
            throw new \Exception(Runtime::trans('missing_mimetype'));
        }

        foreach ( $extensions as $extension ) {
            if ( $this->isExtensionAllowed($extension) ) {
                return;
            }
        }

        throw new \Exception(Runtime::trans('invalid_resource_type'));
    }

    public function exists()
    {
        return file_exists($this->realPath);
    }

    public function createGroupSubDir()
    {
        $groupSubDir = $this->getGroupSubDirPath();
        $groupDir = dirname($groupSubDir);

        // 分组父目录必须由安装/初始化流程（aetherupload:groups 或 Install）先建好，这里不越俎代庖
        if ( is_dir($groupDir) === false ) {
            return false;
        }

        // 并发首传时多个请求会同时走到这里抢建同一个子目录，抢输的一方 mkdir() 返回 false
        // 并产生 "mkdir(): File exists" 警告 —— 那不是错误，目录已被别人建好了。
        // 标准做法是「失败后再查一次」，否则并发首传会被误判成 create_subfolder_fail。
        if ( ! is_dir($groupSubDir) && ! @mkdir($groupSubDir, 0755) && ! is_dir($groupSubDir) ) {
            return false;
        }

        return true;
    }

    public function calculateHash()
    {
        return md5_file($this->realPath);
    }

    public function getPath()
    {
        return ConfigMapper::get('root_dir') . DIRECTORY_SEPARATOR . $this->groupDir . DIRECTORY_SEPARATOR . $this->groupSubDir . DIRECTORY_SEPARATOR . $this->tempName . '.part';
    }

    public function getRealPath()
    {
        return Runtime::basePath(). DIRECTORY_SEPARATOR .$this->path;
    }

    public function getCompletePath($name)
    {
        return $this->resourcePath($name);
    }

    public function getGroupSubDirPath()
    {
        return $this->resourcePath();
    }

    private function resourcePath($name = null)
    {
        $relative = ConfigMapper::get('root_dir') . DIRECTORY_SEPARATOR . $this->groupDir . DIRECTORY_SEPARATOR . $this->groupSubDir;

        if ( $name !== null ) {
            $relative .= DIRECTORY_SEPARATOR . $name;
        }

        return Runtime::basePath() . DIRECTORY_SEPARATOR . $relative;
    }

    public function __set($property, $value)
    {
        if ( $property === 'chunkIndex' ) {
            $this->header->write($value);
        }
    }

    public function __get($property)
    {
        if ( $property === 'chunkIndex' ) {
            return $this->header->read();
        }

        return null;
    }

    public function __unset($property)
    {
        if ( $property === 'chunkIndex' ) {
            $this->header->delete();
        }
    }



}