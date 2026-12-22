<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Click;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenu\Model\Click\ClickLinks;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WrittenFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\ProductGlimpseInterface;
use PHPUnit\Framework\TestCase;

class ClickDestinationTest extends TestCase
{
    public function testCheckingASingleCardDoesNotDependOnUnrelatedProductsInItsPanel(): void
    {
        $f = new WrittenFactoryFake();
        $link = $f->link('/same');
        $panel = $f->panel([
            $f->column('col', 'col', 12, [], [], [
                $f->block(
                    'gone',
                    'gone',
                    'products',
                    all: $f->entry('gone:3', 'gone', 'All', $link),
                    values: ['ids' => [3]]
                ),
                $f->block('picks', 'picks', 'products', values: ['ids' => [7]]),
                $f->block('broken', 'broken', 'products', values: ['ids' => [9]]),
            ]),
        ]);
        $menu = $f->menu(
            $f->head(7, 1, 'sample', 'abc', '', '', [], false, true, [], [], 'open', 'page'),
            'Shop',
            WriteFixture::design([]),
            [$f->entry('top', 'top', 'Top', $link, $panel)]
        );
        $products = $this->createStub(ProductGlimpsesInterface::class);
        $product = $this->createStub(ProductGlimpseInterface::class);
        $products->method('of')->willReturnCallback(static function (int $storeId, array $ids) use ($product): array {
            if (in_array(9, $ids, true)) {
                throw new \RuntimeException('Unrelated product cannot be loaded.');
            }

            return in_array(7, $ids, true) ? [7 => $product] : [];
        });
        $links = new ClickLinks($products);
        self::assertTrue($links->contains($menu, 'top', 'picks:p7'));
        self::assertFalse($links->contains($menu, 'top', 'gone:3'));
        self::assertTrue($links->contains($menu, 'top', 'top'));
    }
}
