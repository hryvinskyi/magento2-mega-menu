<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Picture;

use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * The rule every picture a part names keeps: a picture file below the menu's own folder or the media browser's
 *
 * The path is relative to the media folder: below `mega_menu/` or `wysiwyg/`, ending in .jpg, .jpeg, .png, .webp or
 * .gif in either case, at most 255 characters, with no `..`, no backslash and no control character, so a stored
 * path never leaves the folder it names.
 */
class PicturePath
{
    private const PATTERN = '~^(mega_menu|wysiwyg)/[^\\\\\x00-\x1f\x7f]+\.(jpe?g|png|webp|gif)$~iD';
    private const MAX_LENGTH = 255;

    /**
     * Refuse a path that is not one of a picture this rule accepts
     *
     * @param string $path
     * @param string $at the place of the path in the document
     * @return void
     * @throws InvalidTreeException
     */
    public function check(string $path, string $at): void
    {
        if (strlen($path) > self::MAX_LENGTH || str_contains($path, '..') || !preg_match(self::PATTERN, $path)) {
            throw new InvalidTreeException(
                __(
                    'A picture is a .jpg, .jpeg, .png, .webp or .gif file of at most %1 characters below "mega_menu/" '
                    . 'or "wysiwyg/" in the media folder.',
                    self::MAX_LENGTH
                ),
                $at
            );
        }
    }
}
