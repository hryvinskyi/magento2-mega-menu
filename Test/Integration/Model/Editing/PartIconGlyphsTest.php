<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Editing;

use Hryvinskyi\Icons\Api\PageGlyphsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Editing\PartIconsInterface;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

/**
 * Every icon a part may show is among the glyphs an admin page prints, so a screen that offers part icons draws each
 * one, an icon another module adds to the list included
 */
#[AppArea('adminhtml')]
class PartIconGlyphsTest extends TestCase
{
    public function testEveryPartIconIsAGlyphTheAdminPagesPrint(): void
    {
        $names = Objects::get(PartIconsInterface::class)->names();
        $printed = Objects::get(PageGlyphsInterface::class)->getGlyphs()['material-symbols-outlined']['glyphs'] ?? [];

        self::assertSame(
            ['icons named' => true, 'not printed' => []],
            ['icons named' => $names !== [], 'not printed' => array_values(array_diff($names, array_keys($printed)))]
        );
    }
}
