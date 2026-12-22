<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\StructureFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SeedEligibilityTest extends TestCase
{
    /** @return array<string,array{string}> */
    public static function omittedFields(): array
    {
        return [
            'only one level' => ['depth'],
            'include categories already linked' => ['rest'],
            'include empty categories' => ['hideEmpty'],
        ];
    }

    #[DataProvider('omittedFields')]
    public function testWriterDefaultsThatChangeTheGroupPreventStarterReplacement(string $field): void
    {
        $group = [
            'id' => 'catalogue', 'k' => 'cats', 'root' => ['k' => 'root'],
            'depth' => 2, 'rest' => true, 'hideEmpty' => true, 'sort' => 'pos',
        ];
        unset($group[$field]);
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([$group]));
        self::assertFalse(StructureFixture::structure()->isSeed($tree));
    }
}
