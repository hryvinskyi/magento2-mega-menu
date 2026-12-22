<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StructureFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use PHPUnit\Framework\TestCase;

class StarterTest extends TestCase
{
    public function testAnEditorsOwnGroupWithTheSameOptionsIsNotTheOriginalStarter(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([[
            'id' => 'my-group',
            'k' => 'cats',
            'root' => ['k' => 'root'],
            'rest' => true,
            'depth' => 2,
            'sort' => 'pos',
            'hideEmpty' => true,
        ]]));
        self::assertFalse(StructureFixture::structure()->isSeed($tree));
    }

    public function testRetryingAStarterCannotRemoveACustomizedCatalogueGroup(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([[
            'id' => 'catalogue',
            'k' => 'cats',
            'root' => ['k' => 'root'],
            'depth' => 2,
            'rest' => true,
            'hideEmpty' => true,
            'sort' => 'pos',
            't' => ['*' => 'Hand picked'],
        ]]));
        $row = StructureFixture::structure()->build(
            [
                'initial' => true, 'locale' => 'en_US', 'translate' => false, 'wording' => true,
                'categories' => [
                    ['id' => 4, 'name' => 'Bags', 'products' => 5, 'searches' => 0],
                    ['id' => 5, 'name' => 'Hats', 'products' => 5, 'searches' => 0],
                ],
                'panels' => [], 'titles' => [],
            ],
            [
                'action' => 'starter', 'text' => 'New menu', 'target' => '',
                'groups' => [['title' => 'Travel', 'categories' => [4]], ['title' => 'Town', 'categories' => [5]]],
            ],
            $tree,
            $tree,
            EvidenceFixture::of()
        );
        self::assertNull($row);
    }
}
