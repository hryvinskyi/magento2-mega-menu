<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\DescriptionFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use PHPUnit\Framework\TestCase;

/**
 * What a screen creates from the descriptions is a menu the engine reads back
 */
class NewPartFromDescriptionTest extends TestCase
{
    public function testAnItemGivenASubmenuHoldsThePartsThatSubmenuSaysItStartsWithAndTheMenuIsReadBack(): void
    {
        $shop = new DescriptionFixture();
        $item = $shop->partKind('item');

        foreach ($shop->descriptions->submenus() as $submenu) {
            $fields = ['sub' => $submenu->getCode()];
            foreach ($submenu->getRequiredFields() as $name) {
                $fields[$name] = $shop->value($shop->field($item, $name));
            }
            $kids = [];
            foreach ($submenu->getStartingChildren() as $child) {
                $kids[] = $shop->stored($child);
            }
            if ($kids !== []) {
                $fields['kids'] = $kids;
            }

            $tree = $shop->parser->parse(TreeFixture::menu([$shop->stored('item', $fields)]));

            $read = $tree->getParts()[0];
            self::assertSame(
                $submenu->getStartingChildren(),
                array_map(
                    static fn (object $part): string => $part->getKind(),
                    $read->getChildren()
                ),
                sprintf('what an item opening "%s" starts with', $submenu->getCode())
            );
        }
    }

    public function testANewColumnIsTheWholeWidthOfThePanel(): void
    {
        $shop = new DescriptionFixture();

        $tree = $shop->parser->parse(TreeFixture::menu([
            $shop->stored('item', ['sub' => 'mega', 'kids' => [$shop->stored('col')]]),
        ]));

        self::assertSame(12, $tree->getParts()[0]->getChildren()[0]->getValues()->number('w'));
    }

    public function testAnItemStartsAsATitleThatLeadsNowhereAndOpensNothing(): void
    {
        $shop = new DescriptionFixture();

        $tree = $shop->parser->parse(TreeFixture::menu([$shop->stored('item')]));

        $read = $tree->getParts()[0];
        self::assertSame('none', $read->getValues()->child('link')->text('k'), 'it links nowhere');
        self::assertSame([], $read->getChildren(), 'nothing opens under it');
    }
}
