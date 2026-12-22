<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture\Adapter;

use Magento\Framework\Filesystem\Directory\WriteInterface;

/**
 * Whether an untrusted path stays inside the media folder: one that is absolute, names a parent folder, holds a
 * backslash or a control character, or leads outside the folder once resolved (through a link, say) does not, and
 * nothing outside the media folder is read through it
 */
class MediaFolder
{
    /**
     * Whether a path names a file inside the media folder, read as written and again once resolved
     *
     * @param WriteInterface $media The media folder, through the handle that names the driver its files are kept by
     * @param string $path
     * @return bool
     */
    public function holds(WriteInterface $media, string $path): bool
    {
        if ($path === ''
            || str_starts_with($path, '/')
            || str_contains($path, '..')
            || str_contains($path, '\\')
            || preg_match('/[\x00-\x1f]/', $path) === 1
        ) {
            return false;
        }
        $driver = $media->getDriver();
        $root = $driver->getRealPath($media->getAbsolutePath());
        $resolved = $driver->getRealPath($media->getAbsolutePath($path));

        return is_string($root) && is_string($resolved) && str_starts_with($resolved, rtrim($root, '/') . '/');
    }
}
