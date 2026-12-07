<?php

namespace Dashed\DashedCore\Filesystem;

use Illuminate\Filesystem\AwsS3V3Adapter;

/**
 * Flysystem's has() does a HEAD and, for a missing file, falls back to a
 * ListObjectsV2 (directory check). On DigitalOcean Spaces that list call can hang,
 * so every missing PDF cost 10s+ and jammed php-fpm. The dashed disk only holds
 * files, so a HEAD-only check is enough.
 */
class HeadOnlyS3Adapter extends AwsS3V3Adapter
{
    public function exists($path)
    {
        return $this->driver->fileExists($path);
    }
}
