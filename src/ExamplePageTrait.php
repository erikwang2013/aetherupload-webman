<?php
namespace AetherUpload;

trait ExamplePageTrait
{

    function postExamplePage()
    {
        $file1Input = Runtime::request()->input('file1');
        $file1 = htmlspecialchars(is_scalar($file1Input) ? (string)$file1Input : '', ENT_QUOTES, 'UTF-8');

        return '表单提交的数据（已上传资源的保存路径）：'.
         '<pre>'.
        htmlspecialchars(json_encode(Runtime::request()->all()), ENT_QUOTES, 'UTF-8').PHP_EOL.PHP_EOL.

        '获得已上传资源file1的<b>访问链接</b>' . PHP_EOL.
        'a.(手动)通过请求路由"域名(分布式启用时应当为储存服务器的域名)/aetherupload/display/"+file1 '.
        '<a href="' . ConfigMapper::get('route_display') . '/' . $file1 . '" target="_blank">访问file1</a> ' . PHP_EOL.
        'b.(自动)通过全局帮助方法{{ aetherupload_display_link(file1)  }} '.
        '<a href="' . aetherupload_display_link($file1) . '" target="_blank">访问file1</a>' . PHP_EOL.
        'c.(自动)通过工具类方法{{ \AetherUpload\Util::getDisplayLink(file1)  }} '.
        '<a href="' . Util::getDisplayLink($file1) . '" target="_blank">访问file1</a>' . PHP_EOL.        PHP_EOL.

        '获得已上传资源file1的<b>下载链接</b>' . PHP_EOL.
        'a.(手动)通过请求路由"域名(分布式启用时应当为储存服务器的域名)/aetherupload/download/"+file1+"/newname" '.
        '<a href="' . ConfigMapper::get('route_download') . '/' . $file1 . '/newname" target="_blank">下载file1</a> ' . PHP_EOL.
        'b.(自动)通过全局帮助方法{{ aetherupload_download_link(file1,newname)  }} '.
        '<a href="' . aetherupload_download_link($file1, 'newname') . '" target="_blank">下载file1</a>' . PHP_EOL.
        'c.(自动)通过工具类方法{{ \AetherUpload\Util::getDownloadLink(file1,newname)  }} '.
        '<a href="' . Util::getDownloadLink($file1, 'newname') . '" target="_blank">下载file1</a>' . PHP_EOL;
    }

    function examplePageSource()
    {
        return '<html><head><title>AetherUpload 示例页源码</title>'
            . '<link rel="icon" type="image/svg+xml" href="/vendor/aetherupload/js/aetherupload-pet.svg"></head>'
            . '<body style="background:#222;color:#ddd;font-size:16px;">'
            . '<img src="/vendor/aetherupload/js/aetherupload-pet.svg" width="44" alt="" style="margin:10px 0 0 10px">'
            . '<pre>' . htmlspecialchars(file_get_contents(__DIR__ . '/../views/example.blade.php')) . '</pre></body></html>';
    }

    function getExamplePage()
    {
        $petBaseUrl = Pet::BASE_URL;
        $petSmileUrl = Pet::url('smile');
        $petStateExpressions = json_encode(Pet::stateExpressions(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $petStateLabels = json_encode(Pet::stateLabels(), JSON_UNESCAPED_UNICODE);
        $petExpressionLabels = json_encode(Pet::expressionLabels(), JSON_UNESCAPED_UNICODE);
        $petNames = json_encode(Pet::names(), JSON_UNESCAPED_UNICODE);

return <<<EOT
        <!DOCTYPE html>
        <html lang="en-us">
        <head>
            <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
            <title>AetherUpload 示例页</title>
            <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
            <meta name="csrf-token" content="">
            <link rel="icon" type="image/svg+xml" href="/vendor/aetherupload/js/aetherupload-pet.svg">
            <link href="https://cdn.bootcdn.net/ajax/libs/twitter-bootstrap/3.4.1/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-HSMxcRTRxnN+Bdg0JdbxYKrThecOKuH5zCYotlSAcp1+c8xmyTe9GYg1l9a69psu" crossorigin="anonymous">
        </head>
        <body>

        <div class="container">
            <div class="page-header">
                <h1><img id="aetherupload-pet" src="{$petSmileUrl}" width="72" height="72" alt="以太兽" title="点击切换表情" style="vertical-align:-20px;margin-right:10px;cursor:pointer;">This is an example page.</h1>
                <div id="aetherupload-pet-caption" aria-live="polite" style="font-size:12px;color:#888;margin:-8px 0 8px 0;">以太兽 · 待机（点击切换表情）</div>
                <i>view the source code in <a href="/aetherupload/example_source" target="_blank">vendor/erikwang2013/aetherupload-webman/views/example.blade.php</a></i>
            </div>

            <div class="row">
                <form method="post" action="/aetherupload">
                    <div class="form-group " id="aetherupload-wrapper"><!--组件最外部需要一个名为aetherupload-wrapper的id，用以包装组件-->
                        <label><img src="/vendor/aetherupload/js/aetherupload-pet.svg" width="22" alt="" style="vertical-align:-6px;margin-right:6px">文件1(自定义)：</label>
                        <div class="controls">
                            <input type="file" id="aetherupload-resource" onchange="aetherupload(this).setGroup('file').setSavedPathField('#aetherupload-savedpath').setPreprocessRoute('/aetherupload/preprocess').setUploadingRoute('/aetherupload/uploading').setLaxMode(false).success(someCallback).upload()"/>
                    <!--需要一个名为aetherupload-resource的id，用以标识上传的文件，setGroup(...)设置分组名，setSavedPathField(...)设置资源存储路径的保存节点，setPreprocessRoute(...)设置预处理路由，setUploadingRoute(...)设置上传分块路由，setLaxMode(...)设置宽松模式，success(...)可用于声名上传成功后的回调方法名。默认为选择文件后触发上传，也可根据需求手动更改为特定事件触发，如点击提交表单时-->
                        <div class="progress " style="height: 6px;margin-bottom: 2px;margin-top: 10px;width: 200px;">
                        <div id="aetherupload-progressbar" style="background:blue;height:6px;width:0;"></div><!--需要一个名为aetherupload-progressbar的id，用以标识进度条-->
                    </div>
                    <span style="font-size:12px;color:#aaa;" id="aetherupload-output"></span><!--需要一个名为aetherupload-output的id，用以标识提示信息-->
                    <input type="hidden" name="file1" id="aetherupload-savedpath"><!--需要一个自定义名称的id，以及一个自定义名称的name值, 用以标识资源储存路径自动填充位置，默认id为aetherupload-savedpath，可根据setSavedPathField(...)设置为其它任意值-->
                </div>
            </div>

            <div class="form-group " id="aetherupload-wrapper">
                <label>文件2(简略)：</label>
                <div class="controls">
                    <input type="file" id="aetherupload-resource" onchange="aetherupload(this).upload()"/>
                    <div class="progress " style="height: 6px;margin-bottom: 2px;margin-top: 10px;width: 200px;">
                        <div id="aetherupload-progressbar" style="background:blue;height:6px;width:0;"></div>
                    </div>
                    <span style="font-size:12px;color:#aaa;" id="aetherupload-output"></span>
                    <input type="hidden" name="file2" id="aetherupload-savedpath">
                </div>
            </div>
 
            <button type="submit" class="btn btn-primary">点击提交</button>
        </form>

        <hr/>

        <div id="result"></div>

            </div>
        </div>
        <script src="/vendor/aetherupload/js/aetherupload-all.js"></script><!--需引入aetherupload-core.js、zepto.min.js（类似jquery，更轻量化，可与jquery互相代替）、spark-md5.min.js，此文件已包含上述全部，也可分别单独引入 -->

        <!-- <script src="vendor/aetherupload/js/aetherupload-core.js"></script> -->
        <!-- <script src="https://cdn.bootcdn.net/ajax/libs/spark-md5/3.0.0/spark-md5.min.js"></script> -->
        <!-- <script src="https://cdn.bootcdn.net/ajax/libs/zepto/1.2.0/zepto.min.js"></script> -->
        <!-- <script src="https://cdn.bootcdn.net/ajax/libs/jquery/1.9.1/jquery.min.js"></script> -->

        <script>
            // success(someCallback)中声名的回调方法需在此定义，参数someCallback可为任意名称，此方法将会在上传完成后被调用
            // 可使用this对象获得resourceName,resourceSize,resourceTempBaseName,resourceExt,groupSubdir,group,savedPath等属性的值
            someCallback = function () {
        // Example
        // 文件名也是用户输入，拼进 HTML 前必须转义，否则可注入标签/事件属性
        var escapeHtml = function (value) {
            return String(value).replace(/[&<>"']/g, function (c) {
                return {'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[c];
            });
        };
        $('#result').append(
            '<p>执行回调 - 文件已上传，原名：<span >' + escapeHtml(this.resourceName) + '</span> | 大小：<span >' + parseFloat(this.resourceSize / (1000 * 1000)).toFixed(2) + 'MB（按1kb=1000b换算得出）' + '</span> | 储存名：<span >' + escapeHtml(this.savedPath.substr(this.savedPath.lastIndexOf('_') + 1)) + '</span></p>'
        );
        }

        </script>

        <script>
            // 示例页宠物：上传状态 => 表情形态；点击宠物可循环预览全部 12 种形态。
            (function () {
                var pet = document.getElementById('aetherupload-pet');
                var caption = document.getElementById('aetherupload-pet-caption');
                if (!pet) {
                    return;
                }

                var base = '{$petBaseUrl}';
                var stateExpressions = {$petStateExpressions};
                var stateLabels = {$petStateLabels};
                var expressionLabels = {$petExpressionLabels};
                var names = {$petNames};
                var current = 'smile';

                function setPet(expression, label) {
                    if (!expression) {
                        return;
                    }

                    current = expression;
                    pet.src = base + '/' + expression + '.svg';

                    if (caption) {
                        caption.textContent = '以太兽 · ' + (label || expressionLabels[expression] || expression);
                    }
                }

                document.addEventListener('aetherupload:state', function (event) {
                    if (!event.detail || !event.detail.state) {
                        return;
                    }

                    setPet(
                        stateExpressions[event.detail.state] || 'smile',
                        stateLabels[event.detail.state] || ''
                    );
                });

                pet.addEventListener('click', function () {
                    var index = names.indexOf(current);
                    var next = names[(index + 1) % names.length];

                    setPet(next, expressionLabels[next]);
                });
            })();
        </script>
        </body>
        </html>
EOT;

    }


}