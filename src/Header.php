<?php

namespace AetherUpload;


class Header
{
    public $path;
    public $name;
    public $realPath;

    /** @var resource|null 由 lock() 持有的独占锁句柄；读写走同一句柄，避免二次 flock 自锁 */
    private $lockHandle = null;

    public function __construct($tempBaseName)
    {
        $this->name = $tempBaseName;
        $this->path = $this->getRelativePath();
        $this->realPath = $this->getRealPath();
    }

    /**
     * 对 header 加独占锁，用于把「读 chunkIndex → 校验 → 追加分块 → 写 chunkIndex」整段串行化。
     * 文件不存在时抛 read_header_fail（与 read() 同语义）。
     */
    public function lock()
    {
        if ( $this->lockHandle !== null ) {
            return;
        }

        $handle = @fopen($this->realPath, 'r+');

        if ( $handle === false ) {
            throw new \Exception(Runtime::trans('read_header_fail'));
        }

        if ( ! flock($handle, LOCK_EX) ) {
            fclose($handle);
            throw new \Exception(Runtime::trans('read_header_fail'));
        }

        $this->lockHandle = $handle;
    }

    public function unlock()
    {
        if ( $this->lockHandle === null ) {
            return;
        }

        flock($this->lockHandle, LOCK_UN);
        fclose($this->lockHandle);
        $this->lockHandle = null;
    }

    public function write($content)
    {
        $handle = $this->lockHandle === null ? @fopen($this->realPath, 'c') : $this->lockHandle;

        if ( $handle === false ) {
            throw new \Exception(Runtime::trans('write_header_fail'));
        }

        if ( $this->lockHandle === null ) {
            flock($handle, LOCK_EX);
        }

        $ok = ftruncate($handle, 0) !== false && rewind($handle) && fwrite($handle, $content) !== false;

        if ( $this->lockHandle === null ) {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        if ( $ok === false ) {
            throw new \Exception(Runtime::trans('write_header_fail'));
        }
    }

    public function read()
    {
        if ( $this->lockHandle !== null ) {
            rewind($this->lockHandle);
            $content = stream_get_contents($this->lockHandle);
        } else {
            $content = @file_get_contents($this->realPath);
        }

        if ( $content === false ) {
            throw new \Exception(Runtime::trans('read_header_fail'));
        }

        return $content;
    }

    public function delete()
    {
        if ( @unlink($this->realPath) === false ) {
            throw new \Exception(Runtime::trans('delete_header_fail'));
        }
    }

    private function getRelativePath()
    {
        return ConfigMapper::get('root_dir') . DIRECTORY_SEPARATOR . '_header' . DIRECTORY_SEPARATOR . $this->name;
    }

    public function getRealPath()
    {
        return Runtime::basePath(). DIRECTORY_SEPARATOR .$this->path;
    }

    public function exists()
    {
        return file_exists($this->realPath);
    }


}