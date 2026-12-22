<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Tree\Check;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A part's own design holds only what its kind describes, each value one its field allows, refused at its place
 */
class PartDesignCheckerTest extends TestCase
{
    /**
     * @param mixed $design
     * @return array<string, mixed>
     */
    private static function item(mixed $design): array
    {
        return F::item('i_a', ['ds' => $design]);
    }

    /**
     * An item whose panel holds one column with this design and, inside it, a list of links
     *
     * @param array<string, mixed> $column the column's design
     * @param array<string, mixed>|null $link the design of the link inside the list, none when null
     * @return array<string, mixed>
     */
    private static function panel(array $column, ?array $link = null): array
    {
        $linkPart = ['id' => 'l_1', 'k' => 'link', 'link' => ['k' => 'url', 'u' => '/sale']]
            + ($link === null ? [] : ['ds' => $link]);

        return F::item('i_p', ['sub' => 'mega', 'kids' => [
            ['id' => 'c_1', 'k' => 'col', 'w' => 6, 'ds' => $column, 'kids' => [
                ['id' => 'b_1', 'k' => 'links', 'kids' => [$linkPart]],
            ]],
        ]]);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusals(): array
    {
        return [
            'a design that is a list' => [self::item(['#ffffff']), 'kids[0].ds'],
            'a key no field of the design has' => [self::item(['zz' => 1]), 'kids[0].ds.zz'],
            'a colour of three hex digits' => [self::item(['c' => '#fff']), 'kids[0].ds.c'],
            'a size that is no size of the list' => [self::item(['fs' => 17]), 'kids[0].ds.fs'],
            'a size written as text' => [self::item(['fs' => '14']), 'kids[0].ds.fs'],
            'the round corners of an item on a column' => [self::panel(['r' => 999]), 'kids[0].kids[0].ds.r'],
            'padding above and below unlike the padding at the sides' => [
                self::panel(['px' => 16, 'py' => 8]),
                'kids[0].kids[0].ds.py',
            ],
            'padding above and below with none at the sides' => [self::panel(['py' => 8]), 'kids[0].kids[0].ds.py'],
            'an icon the menu does not draw' => [
                self::item(['ic' => ['k' => 'icon', 'v' => 'cat']]),
                'kids[0].ds.ic.v',
            ],
            'a picture that climbs out of the media folder' => [
                self::item(['ic' => ['k' => 'img', 'v' => '../x.jpg']]),
                'kids[0].ds.ic.v',
            ],
            'a picture named where an icon was chosen' => [
                self::item(['ic' => ['k' => 'icon', 'v' => 'wysiwyg/a.jpg']]),
                'kids[0].ds.ic.v',
            ],
            'an icon or picture that names neither' => [self::item(['ic' => ['pos' => 'above']]), 'kids[0].ds.ic.k'],
            'a design of its own on a kind that describes none' => [
                self::panel([], ['c' => '#ffffff']),
                'kids[0].kids[0].kids[0].kids[0].ds',
            ],
        ];
    }

    /**
     * @param array<string, mixed> $part
     */
    #[DataProvider('refusals')]
    public function testADesignValueItsKindDoesNotAllowIsRefusedAtItsPlace(array $part, string $path): void
    {
        try {
            F::parser()->parse(F::menu([$part]));
            self::fail('The design was accepted.');
        } catch (InvalidTreeException $refusal) {
            self::assertSame($path, $refusal->getPath());
        }
    }

    /**
     * @return array<string, array{string, string, list<string>}>
     */
    public static function iconsOfASet(): array
    {
        return [
            'a set the shop holds and does not offer' => ['house-2', 'retired', ['house-2', 'retired']],
            'an icon the set lacks, though the menu has its own' => ['sell', 'strokes', ['sell', 'Line icons']],
        ];
    }

    /**
     * @param list<string> $named
     */
    #[DataProvider('iconsOfASet')]
    public function testAnIconItsSetCannotGiveIsRefusedWithBothNamed(string $icon, string $set, array $named): void
    {
        try {
            F::parser()->parse(F::menu([self::item(['ic' => ['k' => 'icon', 'v' => $icon, 'set' => $set]])]));
            self::fail('The design was accepted.');
        } catch (InvalidTreeException $refusal) {
            self::assertSame('kids[0].ds.ic.v', $refusal->getPath());
            foreach ($named as $name) {
                self::assertStringContainsString($name, $refusal->getMessage());
            }
        }
    }
}
