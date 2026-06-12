<?php

namespace App\Support\Media;

final class ImageUrlBuilder
{
    public static function build(?string $path, int|string|null $lastModified = null): string
    {
        if ($path === null || $path === '') {
            return '';
        }

        $env = config('media.legacy_env') === 'uat' ? 'uat' : 'production';
        $isChina = (bool) config('media.is_china');
        $bucket = config("media.buckets.{$env}.".($isChina ? 'china' : 'default'));

        $root = $isChina
            ? "https://{$bucket}.oss-cn-shanghai.aliyuncs.com"
            : "https://{$bucket}.s3.ap-southeast-1.amazonaws.com";

        if ($lastModified) {
            return $root.$path.'?t='.$lastModified;
        }

        return $root.$path;
    }
}
