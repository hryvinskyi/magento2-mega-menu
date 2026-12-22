<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\BlockKindFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\DescriptionFixture;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use PHPUnit\Framework\TestCase;

/**
 * What a screen that edits a menu may read about the kinds the shop has
 */
class KindDescriptionsTest extends TestCase
{
    public function testTheBlockFieldsExplainTheirPurposeIndependentlyOfTheCurrentSelection(): void
    {
        $shop = new DescriptionFixture();
        $help = [];
        foreach (['banner', 'cms', 'filter', 'link'] as $kind) {
            foreach ($shop->partKind($kind)->getFields() as $field) {
                if ($field->getHelp() !== null) {
                    $help[$kind . '.' . $field->getName()] = $field->getHelp();
                }
            }
        }

        self::assertSame([
            'banner.alt' => 'Read by screen readers in place of the picture.',
            'cms.ident' => 'Edited in Content › Blocks, with Page Builder if you use it.',
            'filter.attr' => 'Attributes that are used in layered navigation.',
            'link.link' => 'A link takes its name from the category or the page, in every store view.',
        ], $help);
    }

    public function testEveryKindOfPartSubmenuAndReferenceTheShopHasDescribesItself(): void
    {
        $shop = new DescriptionFixture();

        self::assertSame(
            ['banner', 'cats', 'cms', 'col', 'filter', 'item', 'link', 'links', 'products'],
            DescriptionFixture::codes($shop->descriptions->parts()),
            'the kinds of part'
        );
        self::assertSame(
            ['drop', 'mega', 'none', 'tabs'],
            DescriptionFixture::codes($shop->descriptions->submenus()),
            'what opens under an item'
        );
        self::assertSame(
            ['cat', 'cms', 'none', 'root', 'tab', 'url'],
            DescriptionFixture::codes($shop->descriptions->references()),
            'the kinds of reference'
        );
    }

    public function testADescribedKindIsFoundByTheCodeItsDescriptionCarries(): void
    {
        $shop = new DescriptionFixture();

        foreach ($shop->descriptions->parts() as $description) {
            self::assertNotNull(
                $shop->parts->of($description->getCode()),
                sprintf('the kind of part described as "%s"', $description->getCode())
            );
        }
        foreach ($shop->descriptions->submenus() as $description) {
            self::assertSame(
                $description->getCode(),
                $shop->submenus->get($description->getCode())->getCode(),
                sprintf('the submenu described as "%s"', $description->getCode())
            );
        }
        foreach ($shop->descriptions->references() as $description) {
            self::assertTrue(
                $shop->references->has($description->getCode()),
                sprintf('the kind of reference described as "%s"', $description->getCode())
            );
        }
    }

    public function testAKindThatDescribesItselfAsNothingIsLeftOutRatherThanGivenADescriptionOfSomeoneElses(): void
    {
        $shop = new DescriptionFixture([new BlockKindFake('widget', ['t'])]);

        self::assertNotNull($shop->parts->of('widget'), 'the shop has the kind');
        self::assertNotContains(
            'widget',
            DescriptionFixture::codes($shop->descriptions->parts()),
            'a kind that describes itself as nothing is described by nobody else'
        );
    }

    public function testACategoryGroupIsDescribedOnceByTheKindThatAlsoStandsAmongTheItems(): void
    {
        $shop = new DescriptionFixture();

        $described = array_filter(
            $shop->descriptions->parts(),
            static fn (object $description): bool => $description->getCode() === 'cats'
        );

        self::assertCount(1, $described, 'a category group is described once');
        self::assertContains(
            Place::TopLevel,
            $shop->partKind('cats')->getPlaces(),
            'a category group stands in the bar as well as in a column'
        );
    }
}
