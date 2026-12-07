<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use PHPUnit\Framework\TestCase;

/**
 * A copy's name fits a menu's name: the source's name gives way, the words that mark the copy never do
 */
class CopyNameTest extends TestCase
{
    public function testACopyOfAMenuWhoseNameHasTheMostCharactersKeepsItsCopyMarkAndFits(): void
    {
        $name = (new MenuName())->ofCopy(str_repeat('ä', 255));

        self::assertSame(
            [255, true, true],
            [
                mb_strlen($name),
                str_ends_with($name, ' (copy)'),
                str_starts_with($name, str_repeat('ä', 248)),
            ]
        );
    }
}
