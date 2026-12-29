<?php

return [

    // webman 插件清单键：框架只加载 enable 为真的插件配置与路由（不是内核逻辑键）
    'enable' => true,

    /*
    |--------------------------------------------------------------------------
    | 启用秒传功能
    |--------------------------------------------------------------------------
    |
    | 【一般设置】默认不启用。需要先安装Redis服务、predis扩展包，其余依赖参考框架手册Redis部分。
    |
    */

    'instant_completion' => false,

    /*
    |--------------------------------------------------------------------------
    | 秒传记录过期时间（秒）
    |--------------------------------------------------------------------------
    |
    | 【一般设置】秒传功能在Redis中保存的hash与存储路径对应记录的有效期，到期后自动过期。默认7天(604800秒)。
    |
    */

    'resource_redis_expire' => 604800,

    /*
    |--------------------------------------------------------------------------
    | 上传根目录名
    |--------------------------------------------------------------------------
    |
    | 【一般设置】位于项目根目录下，修改默认值后需执行控制台命令aetherupload:groups生成对应目录。
    |
    */

    'root_dir' => 'storage/app/aetherupload',

    /*
    |--------------------------------------------------------------------------
    | 上传分块大小（B）
    |--------------------------------------------------------------------------
    |
    | 【一般设置】建议1MB～4MB之间，较小值占用内存少、效率低，较大值占用内存多、效率高，需要小于web服务器和php.ini中的上传限值。
    |
    */

    'chunk_size' => 1000000,

    /*
    |--------------------------------------------------------------------------
    | 子目录生成规则
    |--------------------------------------------------------------------------
    |
    | 【一般设置】分为按年份、按月份、按日期、常量subdir。
    |
    | 支持选项: 'year', 'month', 'date', 'const'
    |
    */

    'resource_subdir_rule' => 'month',

    /*
    |--------------------------------------------------------------------------
    | 资源文件后缀名黑名单
    |--------------------------------------------------------------------------
    |
    | 【一般设置】被禁止资源文件的后缀名集合，凡是匹配成功的资源文件均会被阻止上传，可在一定程度上防范恶意文件上传。
    |
    */

    'forbidden_extensions' => ['php', 'part', 'html', 'shtml', 'htm', 'shtm', 'xhtml', 'xml', 'js', 'jsp', 'asp', 'java', 'py', 'sh', 'bat', 'exe', 'dll', 'cgi', 'htaccess', 'reg', 'aspx', 'vbs'],

    /*
    |--------------------------------------------------------------------------
    | 额外Mime-Type
    |--------------------------------------------------------------------------
    |
    | 【一般设置】如上传文件类型在MimeType.php中不存在，可在此额外添加Mime-Type，格式参照'jpg' => 'image/jpeg'。
    |
    */

    'extra_mime_types' => [],

    /*
    |--------------------------------------------------------------------------
    | nginx内部重定向(X-Accel-Redirect)
    |--------------------------------------------------------------------------
    |
    | 【一般设置】默认不启用，仅在nginx部署下使用。webman的文件响应不实现HTTP Range，大文件下载会整包下发，
    | 视频无法拖动进度条，且整个传输期间占用一个worker进程；开启后改由nginx直接发送文件，worker立即释放，
    | 并支持Range(断点续传、视频拖动)。
    |
    | 需在nginx中为该内部前缀配置location，alias指向项目上传根目录的绝对路径(注意结尾的斜杠)：
    |
    | location /internal-aetherupload/ {
    |     internal;
    |     alias /项目根目录的绝对路径/storage/app/aetherupload/;
    | }
    |
    | 修改root_dir后alias需同步调整；该location必须保留internal，防止外部绕过程序直接访问资源文件。
    |
    */

    'x_accel_redirect' => false,

    /*
    |--------------------------------------------------------------------------
    | 存储驱动
    |--------------------------------------------------------------------------
    |
    | 【一般设置】local（默认，行为与历史版本一致）| s3（S3 兼容对象存储）。
    | 选择 s3 时成品文件直传对象存储，读取走 302 预签名 URL；分块暂存仍在本地。
    | s3 模式需要 ext-curl（见 composer.json 的 suggest）。
    |
    | endpoint 留空 = AWS 默认（按 region 推导）。各家 S3 兼容端点示例（以厂商文档为准）：
    |   阿里云 OSS   https://s3.oss-{region}.aliyuncs.com
    |   腾讯云 COS   https://cos.{region}.myqcloud.com
    |   华为云 OBS   https://obs.{region}.myhuaweicloud.com
    |   Cloudflare R2 https://{account}.r2.cloudflarestorage.com（region 填 auto）
    |   Wasabi https://s3.{region}.wasabisys.com · Backblaze B2 https://s3.{region}.backblazeb2.com
    |   DigitalOcean https://{region}.digitaloceanspaces.com
    |   Oracle https://{namespace}.compat.objectstorage.{region}.oraclecloud.com
    |   IBM COS https://s3.{region}.cloud-object-storage.appdomain.cloud
    |   MinIO / Ceph / Swift(s3api) / 其余自托管：填自家端点，path_style 保持 true
    | 注：Azure Blob 原生不是 S3 协议，需经 S3 网关；OpenStack Swift 需启用 s3api。
    | 完整 40+ 厂商对照（含来源与置信度）见 docs/S3-COMPATIBILITY.md。
    |
    */

    'storage' => [

        'driver' => 'local',

        's3' => [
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

    /*
    |--------------------------------------------------------------------------
    | 中间件
    |--------------------------------------------------------------------------
    |
    | 【一般设置】上传预处理、上传分块、文件展示、文件下载时的路由中间件。
    |
    | 注意：默认全部为空 = 四条路由匿名开放。公网部署必须配置鉴权中间件（登录/签名校验等），
    | 并在网关/nginx 层对上传路由限流：preprocess 每次调用都会新建临时文件与 header（无数量配额），
    | 不设防时可被匿名请求耗尽磁盘/inode 或占满上传带宽。
    |
    */

    'middleware_preprocess' => [], # 上传预处理时的路由中间件（公网部署务必配置鉴权）
    'middleware_uploading'  => [], # 上传文件分块时的路由中间件（公网部署务必配置鉴权）
    'middleware_display'    => [], # 文件展示时的路由中间件
    'middleware_download'   => [], # 文件下载时的路由中间件

    /*
    |--------------------------------------------------------------------------
    | 路由
    |--------------------------------------------------------------------------
    |
    | 【一般设置】上传预处理、上传分块、文件展示、文件下载的路由。修改后，需在前端同时也指定相应路由。
    |
    */

    'route_preprocess' => '/aetherupload/preprocess', # 上传预处理的路由
    'route_uploading'  => '/aetherupload/uploading', # 上传文件分块的路由
    'route_display'    => '/aetherupload/display', # 文件展示的路由
    'route_download'   => '/aetherupload/download', # 文件下载的路由

    /*
    |--------------------------------------------------------------------------
    | 宽松模式
    |--------------------------------------------------------------------------
    |
    | 【一般设置】在某些特殊场景，通过上传前跳过计算hash，可缩短总耗时。此选项开启后，无法进行秒传和完整性校验。默认不启用。
    |
    |   注意：开启后需在前端同时调用setLaxMode(true)方法。
    |
    */

    'lax_mode' => false,

    /*
    |--------------------------------------------------------------------------
    | 资源分组
    |--------------------------------------------------------------------------
    |
    | 【一般设置】可设置多个不同分组，各自拥有独立配置。新增分组并配置后，需执行artisan命令aetherupload:groups创建对应目录。
    |
    */

    'groups' => [

        'file' => [ # 分组名
            'group_dir'                    => 'file', # 分组目录名
            'resource_maxsize'             => 104857600, # 被允许的资源文件最大值(B)，0为不限制，32位系统最大值为2147483647；默认104857600(100MB)，如需不限制请改回0
            'resource_extensions'          => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'svg', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'zip', 'rar', '7z', 'mp4', 'mp3', 'wav'], # 被允许的资源文件扩展名(白名单)，空为不限制；默认白名单仅放行常见图片/文档/音视频，如需其他类型请自行添加。注意：此默认值改变了原"空=不限制"的行为，升级前请确认业务所需类型
            'event_before_upload_complete' => false, # 是否触发上传完成前事件(aetherupload.before_upload_complete)，PartialResource类的实例被注入
            'event_upload_complete'        => false, # 是否触发上传完成后事件(aetherupload.upload_complete)，Resource类的实例被注入
        ],

    ],
];