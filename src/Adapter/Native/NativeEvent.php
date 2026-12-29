<?php

namespace AetherUpload\Adapter\Native;

use AetherUpload\Kernel\Event as KernelEvent;

/**
 * 上传生命周期事件对象（原生 PHP 这一份）。
 *
 * 事件名与载荷的实现、语义在 `AetherUpload\Kernel\Event`；保留本类名是因为监听器的类型声明
 * 写的是 `AetherUpload\Adapter\Native\NativeEvent`（见 tests/Integration/native/App.php）。
 *
 * @see KernelEvent
 */
class NativeEvent extends KernelEvent
{
}
