<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;

/**
 * What a menu's name must be: some text once the spaces around it are taken off, kept without them, of at most
 * 255 characters (the menu table's column)
 */
class MenuName
{
    /**
     * The most characters a menu's name may have
     */
    public const MAX_LENGTH = 255;

    /**
     * Get the name as a menu keeps it
     *
     * @param string $typed The name as it was typed
     * @return string The name without the spaces around it
     * @throws MenuRefusedException With the reason "name missing" when nothing but spaces was typed, or "name too
     *     long" when the name has more characters than a menu's name may have
     */
    public function checked(string $typed): string
    {
        $name = trim($typed);
        if ($name === '') {
            throw new MenuRefusedException(__('A menu needs a name.'), MenuRefusal::NameMissing);
        }
        if (mb_strlen($name) > self::MAX_LENGTH) {
            throw new MenuRefusedException(
                __('A menu’s name has at most 255 characters.'),
                MenuRefusal::NameTooLong
            );
        }

        return $name;
    }

    /**
     * Get the name of a copy of a menu: "‹name› (copy)" in the shop's language
     *
     * When the whole is longer than a menu's name may be, the source's name is shortened until it fits; the words
     * that mark the copy are never cut.
     *
     * @param string $sourceName The name of the menu copied
     * @return string
     */
    public function ofCopy(string $sourceName): string
    {
        return $this->marked($sourceName, static fn (string $name): string => (string)__('%1 (copy)', $name));
    }

    /**
     * Get the name of a menu brought in from an export file: "‹name› (imported)" in the shop's language
     *
     * Shortened the way the name of a copy is: the words that mark the import are never cut.
     *
     * @param string $sourceName The menu's name in the file
     * @return string
     */
    public function ofImport(string $sourceName): string
    {
        return $this->marked($sourceName, static fn (string $name): string => (string)__('%1 (imported)', $name));
    }

    /**
     * A name with the words that mark it, the name shortened until the whole fits
     *
     * @param string $sourceName
     * @param callable(string):string $mark
     * @return string
     */
    private function marked(string $sourceName, callable $mark): string
    {
        $name = $mark($sourceName);
        while (mb_strlen($name) > self::MAX_LENGTH && $sourceName !== '') {
            $excess = mb_strlen($name) - self::MAX_LENGTH;
            $sourceName = rtrim(mb_substr($sourceName, 0, max(0, mb_strlen($sourceName) - $excess)));
            $name = $mark($sourceName);
        }

        return $name;
    }
}
