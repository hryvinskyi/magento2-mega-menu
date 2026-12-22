<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Menu\DesignChangeList;
use Hryvinskyi\MegaMenu\Model\Tree\FieldChanges;
use Hryvinskyi\MegaMenu\Model\Tree\StoredValueEquality;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ChangeListFactoryFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The changes between two Designs of a menu name every field whose stored value differs, with its value before and
 * after; the breakpoints the bar starts from are one field, whatever order their names are stored in
 */
class DesignChangeListTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>, list<array{string, mixed, mixed}>}>
     */
    public static function designs(): array
    {
        return [
            'the bar aligned to the left' => [
                ['align' => 'left', 'barFrom' => ['luma' => 'lg', 'hyva' => 'md']],
                [['align', 'center', 'left']],
            ],
            'nothing changed but the order the breakpoint sets are stored in' => [
                ['align' => 'center', 'barFrom' => ['hyva' => 'md', 'luma' => 'lg']],
                [],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $changed
     * @param list<array{string, mixed, mixed}> $expected
     */
    #[DataProvider('designs')]
    public function testListsEveryDesignFieldThatDiffers(array $changed, array $expected): void
    {
        $factory = new ChangeListFactoryFake();
        $list = new DesignChangeList(new FieldChanges($factory, new StoredValueEquality()));
        $live = ['align' => 'center', 'uppercase' => false, 'barFrom' => ['luma' => 'lg', 'hyva' => 'md'],
            'trigger' => 'hover', 'accent' => ''];

        $changes = $list->between($live, $changed + $live);

        self::assertSame($expected, array_map(
            static fn (FieldChangeInterface $field): array => [
                $field->getField(),
                $field->getBefore(),
                $field->getAfter(),
            ],
            $changes
        ));
    }
}
