<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\DescriptionFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteFixture;
use PHPUnit\Framework\TestCase;

class KindLabelsTest extends TestCase
{
    public function testTheEditorOffersBlocksByTheirShortNames(): void
    {
        $shop = new DescriptionFixture();

        self::assertSame(
            ['cats' => 'Category group', 'banner' => 'Banner', 'cms' => 'CMS block'],
            [
                'cats' => $shop->partKind('cats')->getLabel(),
                'banner' => $shop->partKind('banner')->getLabel(),
                'cms' => $shop->partKind('cms')->getLabel(),
            ]
        );
    }

    public function testTheCategoryGroupKeepsItsNameWhenDescribedAsAColumnBlock(): void
    {
        $blocks = (new WriteFixture())->blockKinds();

        self::assertSame('Category group', $blocks->get('cats')->describe()?->getLabel());
    }
}
