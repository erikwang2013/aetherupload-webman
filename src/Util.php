<?php

namespace AetherUpload;

class Util
{
    /**
     * The rule of naming a temporary file
     * @return string
     */
    public static function generateTempName()
    {
        return bin2hex(random_bytes(8));
    }

    public static function getFileName($baseName, $ext)
    {
        return $baseName . '.' . $ext;
    }

    public static function isSafePathComponent($value, $allowDot = false, $maxLength = null)
    {
        $pattern = $allowDot ? '/^[a-zA-Z0-9_\-][a-zA-Z0-9_\-\.]*$/' : '/^[a-zA-Z0-9_\-]+$/';

        if ( $value === '' || preg_match($pattern, (string)$value) !== 1 ) {
            return false;
        }

        return $maxLength === null || strlen((string)$value) <= $maxLength;
    }

    public static function generateSubDirName()
    {
        switch ( ConfigMapper::get('resource_subdir_rule') ) {
            case "year":
                $name = @date("Y", time());
                break;
            case "month":
                $name = @date("Ym", time());
                break;
            case "date":
                $name = @date("Ymd", time());
                break;
            case "const":
                $name = "subdir";
                break;
            default :
                $name = @date("Ym", time());
                break;
        }

        return $name;
    }

    public static function getDisplayLink($savedPath)
    {

        return ConfigMapper::get('route_display') . '/' . $savedPath;
    }

    public static function getDownloadLink($savedPath, $newName)
    {

        return ConfigMapper::get('route_download') . '/' . $savedPath . '/' . $newName;
    }

    public static function deleteResource($savedPath)
    {
        $params = SavedPathResolver::decode($savedPath);

        try {

            ConfigMapper::applyGroupConfig($params->group);

            $resource = new Resource($params->group, ConfigMapper::get('group_dir'), $params->groupSubDir, $params->resourceName);

            // 文件已不存在时跳过 delete()：deleteResource 是幂等操作，且仍要清理秒传记录，
            // 否则记录会指向不存在的文件、后续同内容上传被秒传到一个 404 的 savedPath
            if ( $resource->exists() ) {
                $resource->delete();
            }

            // 删除文件后联动清理秒传记录，避免返回已删除文件的 savedPath
            self::deleteRedisSavedPath($savedPath);

            return true;

        } catch ( \Exception $e ) {

            return false;
        }
    }

    public static function getResource($savedPath)
    {

        $params = SavedPathResolver::decode($savedPath);

        try {

            ConfigMapper::applyGroupConfig($params->group);

            $resource = new Resource($params->group, ConfigMapper::get('group_dir'), $params->groupSubDir, $params->resourceName);

            return $resource;

        } catch ( \Exception $e ) {

            return false;
        }
    }

    public static function deleteRedisSavedPath($savedPath)
    {
        $params = SavedPathResolver::decode($savedPath);

        try {

            $savedPathKey = RedisSavedPath::getKey($params->group, pathinfo($params->resourceName, PATHINFO_FILENAME));

            return RedisSavedPath::delete($savedPathKey);

        } catch ( \Exception $e ) {

            return false;

        }
    }


}
