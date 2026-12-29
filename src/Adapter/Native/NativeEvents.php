<?php

namespace AetherUpload\Adapter\Native;

use AetherUpload\Kernel\Event as KernelEvent;
use AetherUpload\Kernel\Psr14Events;

/**
 * 事件端口：注册表 + 逐个 try/catch。
 *
 * 内核的硬性语义是「监听器抛异常不影响上传响应」（webman 的实现会吞掉），实现与理由都在
 * `AetherUpload\Kernel\Psr14Events`（Slim 与 Yii3 共用同一份）。原生 PHP 没有外部 PSR-14 派发器，
 * 所以这里只覆写事件工厂（派发出去的对象必须是 `Adapter\Native\NativeEvent`）。
 *
 * 注册方式：构造时传 `listeners`（形如 ['aetherupload.upload_complete' => callable|callable[]]），
 * 异常交给 logger：默认 error_log()，可由 `logger` 选项换成 PSR-3 或自己的可调用对象。
 *
 * @see Psr14Events
 */
class NativeEvents extends Psr14Events
{
    /**
     * @param array<string,callable|array<int,callable>> $listeners
     * @param object|callable|null                       $logger
     */
    public function __construct(array $listeners = [], $logger = null)
    {
        // 第二个参数是 logger（原生 PHP 没有外部 dispatcher），与 Psr14Events 的三参构造对齐
        parent::__construct($listeners, null, $logger);
    }

    /**
     * @param mixed $payload
     */
    protected function createEvent(string $name, $payload): KernelEvent
    {
        return new NativeEvent($name, $payload);
    }
}
