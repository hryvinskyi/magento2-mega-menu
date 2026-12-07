<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Block;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\TestCase;

/**
 * A CMS block in a column of a panel; the shop has one enabled block, `summer-promo`, in row 4
 */
class CmsBlockTest extends TestCase
{
    private function shop(): F
    {
        $shop = (new F())->category(10, F::ROOT, 'Women')->stocked(10);
        $shop->cmsBlocks->blocks = ['summer-promo' => 4];

        return $shop;
    }

    /**
     * The block a panel's only column holds, or null when the block was left out
     *
     * @param array<string,mixed> $fields
     */
    private static function written(F $shop, array $fields): ?WrittenBlockInterface
    {
        $item = [
            'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
            'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [['id' => 'b_1', 'k' => 'cms'] + $fields]]],
        ];
        $panel = $shop->write([$item])->getEntries()[0]->getSubmenu();

        return $panel?->getColumns()[0]->getBlocks()[0];
    }

    public function testAnEnabledBlockIsWrittenWithItsIdentifierAndTheTagsThePlatformCleansWhenItChanges(): void
    {
        $block = self::written($this->shop(), ['ident' => 'summer-promo', 't' => ['*' => 'This week']]);

        self::assertNotNull($block);
        self::assertSame('cms', $block->getKind());
        self::assertSame('This week', $block->getTitle());
        self::assertSame(['identifier' => 'summer-promo'], $block->getValues());
        self::assertSame(['cms_b_4', 'cms_b_summer-promo'], $block->getCacheTags());
    }

    public function testABlockTheStoreViewDoesNotShowIsLeftOut(): void
    {
        self::assertNull(self::written($this->shop(), ['ident' => 'winter-promo']));
    }

    public function testAnIdentifierWithACharacterOtherThanLettersDigitsHyphenOrUnderscoreIsRefused(): void
    {
        try {
            $this->shop()->write([[
                'id' => 'i_women', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 10], 'sub' => 'mega',
                'kids' => [[
                    'id' => 'c_1', 'k' => 'col', 'w' => 12,
                    'kids' => [['id' => 'b_1', 'k' => 'cms', 'ident' => 'summer promo']],
                ]],
            ]]);
            self::fail('The identifier was accepted.');
        } catch (InvalidTreeException $e) {
            self::assertSame('kids[0].kids[0].kids[0].ident', $e->getPath());
        }
    }
}
