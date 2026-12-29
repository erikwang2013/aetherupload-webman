<?php

/**
 * 框架无关的插件配置（Laravel / ThinkPHP / Hyperf / Yii / Yii3 / Slim / Symfony / 原生 PHP 适配器读取它）。
 *
 * 键名是内核的「逻辑键」——与 config/app.php（webman 版）完全一致，
 * 区别只在于没有 webman 的 plugin.erikwang2013.aetherupload-webman.app. 前缀。
 * 两个文件经由 tests/ConfigParityTest.php 强制保持键集合一致，改一边必须改另一边。
 *
 * 各框架的落点：
 *   Laravel  config/aetherupload.php（mergeConfigFrom，宿主可 vendor:publish 覆盖）
 *   Symfony  Configuration 树 → 参数 aetherupload.*
 *   Hyperf   config/autoload/aetherupload.php
 *   ThinkPHP aetherupload.（Config facade）
 *   Yii      params['aetherupload']
 *   Yii3     构造适配器时显式传入（Bootstrap::bind 的第一个参数，Yii3 没有全局配置函数）
 *   Slim     构造适配器时显式传入
 *   原生 PHP 构造适配器时显式传入
 */

return [

    // 秒传：需要 Redis 与浏览器支持 FileReader/File.slice()，缺一不可。默认关闭。
    'instant_completion' => false,

    // 秒传记录在 Redis 中的存活秒数（默认 7 天）
    'resource_redis_expire' => 604800,

    // 上传根目录名（相对项目根）
    'root_dir' => 'storage/app/aetherupload',

    // 分块大小（字节）。建议 1MB～4MB，且需小于 web 服务器与 php.ini 的上传限值
    'chunk_size' => 1000000,

    // 子目录生成规则：year / month / date / const
    'resource_subdir_rule' => 'month',

    // 后缀名黑名单：命中的一律拒绝
    'forbidden_extensions' => ['php', 'part', 'html', 'shtml', 'htm', 'shtm', 'xhtml', 'xml', 'js', 'jsp', 'asp', 'java', 'py', 'sh', 'bat', 'exe', 'dll', 'cgi', 'htaccess', 'reg', 'aspx', 'vbs'],

    // 额外 MIME 映射（MimeType.php 里没有的类型在此补充，格式 'jpg' => 'image/jpeg'）
    'extra_mime_types' => [],

    // 路由中间件（数组；各框架的挂载方式见对应适配器）
    // 注意：默认全部为空 = 四条路由匿名开放。公网部署必须配置鉴权中间件（登录/签名校验等），
    // 并在网关/nginx 层对上传路由限流：preprocess 每次调用都会新建临时文件与 header（无数量配额），
    // 不设防时可被匿名请求耗尽磁盘/inode 或占满上传带宽。
    'middleware_preprocess' => [],
    'middleware_uploading'  => [],
    'middleware_display'    => [],
    'middleware_download'   => [],

    // 四条路由路径（改这里需要前端同步调用 setXxxRoute()）
    'route_preprocess' => '/aetherupload/preprocess',
    'route_uploading'  => '/aetherupload/uploading',
    'route_display'    => '/aetherupload/display',
    'route_download'   => '/aetherupload/download',

    // 宽松模式：上传前跳过计算 hash，缩短总耗时；开启后无法秒传与完整性校验
    'lax_mode' => false,

    // 交由 nginx 直发文件（X-Accel-Redirect），补齐 Range 与大文件断点下载
    'x_accel_redirect' => false,

    // 存储驱动：local（默认，行为与历史版本一致）| s3（S3 兼容对象存储）
    'storage' => [

        'driver' => 'local',

        's3' => [
            // endpoint 留空 = AWS 默认（按 region 推导）。各家 S3 兼容端点示例（以厂商文档为准）：
            //   阿里云 OSS   https://s3.oss-{region}.aliyuncs.com
            //   腾讯云 COS   https://cos.{region}.myqcloud.com
            //   华为云 OBS   https://obs.{region}.myhuaweicloud.com
            //   Cloudflare R2 https://{account}.r2.cloudflarestorage.com（region 填 auto）
            //   Wasabi https://s3.{region}.wasabisys.com · Backblaze B2 https://s3.{region}.backblazeb2.com
            //   DigitalOcean https://{region}.digitaloceanspaces.com
            //   Oracle https://{namespace}.compat.objectstorage.{region}.oraclecloud.com
            //   IBM COS https://s3.{region}.cloud-object-storage.appdomain.cloud
            //   MinIO / Ceph / Swift(s3api) / 其余自托管：填自家端点，path_style 保持 true
            // 注：Azure Blob 原生不是 S3 协议，需经 S3 网关；OpenStack Swift 需启用 s3api。
            // 完整 40+ 厂商对照（含来源与置信度）见 docs/S3-COMPATIBILITY.md。
            'endpoint'   => '',
            'region'     => 'us-east-1',
            'bucket'     => '',
            'access_key' => '',
            'secret_key' => '',
            'path_style' => true,      // 自托管（MinIO/Ceph 等）必须 true；AWS 等公有云可用 false
            'prefix'     => '',        // 对象键前缀（可空）
            'multipart_threshold' => 104857600, // 超过此大小走 multipart（S3 单次 PUT 硬上限 5GB）
            // 签名时 payload 哈希形态：hash（默认，签真实内容哈希；AWS/MinIO/Hetzner 等）
            // | unsigned（发 UNSIGNED-PAYLOAD；华为云 OBS 等只接受该形式的实现需要它）
            'payload_signing' => 'hash',
        ],

    ],

    // 资源分组
    'groups' => [

        'file' => [
            'group_dir'                    => 'file',
            'resource_maxsize'             => 104857600,
            'resource_extensions'          => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', '7z', 'mp4', 'mp3', 'wav'],
            'event_before_upload_complete' => false,
            'event_upload_complete'        => false,
        ],

    ],
];
