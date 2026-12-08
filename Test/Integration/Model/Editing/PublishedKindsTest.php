<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Editing;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionsInterface;
use PHPUnit\Framework\TestCase;

/**
 * What every kind of part the shop publishes says about the way a screen draws it
 *
 * The kinds come from the pools the container fills, so a kind another module contributes is held to the same two
 * things as the module's own: it names the glyph its rows are drawn with, and it puts its fields in sections a
 * screen can print one after another.
 */
class PublishedKindsTest extends TestCase
{
    public function testEveryKindOfPartTheShopPublishesNamesTheGlyphItsRowsAreDrawnWith(): void
    {
        $described = $this->published();

        $without = array_map(
            static fn (KindDescriptionInterface $kind): string => $kind->getCode(),
            array_filter($described, static fn (KindDescriptionInterface $kind): bool => $kind->getIcon() === '')
        );

        self::assertSame([], array_values($without), 'kinds of part that name no glyph');
    }

    public function testTheFieldsOfAKindStandInSectionsThatOpenAndCloseOnceEach(): void
    {
        $seen = [];
        $reopened = [];
        foreach ($this->published() as $kind) {
            $opened = [];
            $standing = null;
            foreach ($kind->getFields() as $field) {
                $group = $field->getGroup();
                $seen[] = $kind->getCode() . ': ' . $group;
                if ($group === $standing) {
                    continue;
                }
                if (in_array($group, $opened, true)) {
                    $reopened[] = $kind->getCode() . ': ' . $group;
                }
                $opened[] = $group;
                $standing = $group;
            }
        }

        self::assertNotSame([], $seen, 'the published kinds describe fields');
        self::assertSame([], $reopened, 'sections a kind returns a field to after a later field left them');
    }

    /**
     * Every kind of part the shop publishes, with the fields it describes
     *
     * @return list<KindDescriptionInterface>
     */
    private function published(): array
    {
        $described = Objects::get(KindDescriptionsInterface::class)->parts();

        self::assertNotSame([], $described, 'the shop publishes kinds of part');

        return $described;
    }
}
