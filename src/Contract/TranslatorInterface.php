<?php

namespace AetherUpload\Contract;

interface TranslatorInterface
{
    /**
     * 取翻译文本。
     *
     * 硬性语义：**未命中时必须返回 $key 本身**。
     * 抛出点用 Runtime::trans('key') 构造异常消息；UploadController::fail() 同时比对原始 key 与
     * 当前语种的译文来判定错误能否对外暴露。宿主翻译器若未命中时返回空串或完整 id（Laravel 的
     * domain 形式），错误文案会把内部 id 或空串暴露给客户端。
     */
    public function trans(string $key): string;

    /** 设置本次请求/协程的语种，不得跨请求泄漏 */
    public function setLocale(string $locale): void;

    public function getLocale(): string;

    /**
     * 登记 $directory/$locale/messages.php 这份语言文件。
     * 同一进程内重复调用必须幂等（webman 是常驻进程，构造函数里的重复登记会造成无谓 I/O）。
     */
    public function loadMessages(string $directory, string $locale): void;
}
