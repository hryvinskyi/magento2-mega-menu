<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\CopiedTree;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\DraftContentFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A copy of a menu starts from the tree and the Design live now, or from the menu's draft when it was never published
 */
class CopiedTreeTest extends TestCase
{
    private const NOW = '2026-12-04 10:00:00';

    /**
     * @return array<string, array{bool, string, string}>
     */
    public static function sources(): array
    {
        return [
            'a menu with a regular version in effect now' => [true, 'i_live', '#2f5d50'],
            'a menu never published' => [false, 'i_draft', '#7a4b1f'],
        ];
    }

    #[DataProvider('sources')]
    public function testACopyStartsFromTheTreeAndTheDesignLiveNowOrFromTheDraft(
        bool $published,
        string $partId,
        string $accent
    ): void {
        $regulars = $this->createStub(RegularStoreInterface::class);
        $regulars->method('regularsOf')->willReturnMap([
            [7, $published ? [$this->version(VersionInterface::KIND_REGULAR, 'i_live', '#2f5d50')] : []],
        ]);
        $drafts = $this->createStub(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturnMap([
            [7, $this->version(VersionInterface::KIND_DRAFT, 'i_draft', '#7a4b1f')],
        ]);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')));

        $copied = (new CopiedTree(
            $drafts,
            new CurrentRegular($regulars, new LiveVersionRule(), $clock),
            new DraftContentFactoryFake()
        ))->content(7);

        self::assertSame([[$partId], $accent], [$copied->getTree()->getIds(), $copied->getDesign()->getAccent()]);
    }

    private function version(string $kind, string $partId, string $accent): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            $kind === VersionInterface::KIND_DRAFT ? 2 : 1,
            7,
            $kind,
            $kind === VersionInterface::KIND_DRAFT ? null : 1,
            '',
            F::menu([F::item($partId)]),
            null,
            $kind === VersionInterface::KIND_DRAFT ? null : '2026-12-01 00:00:00',
            null,
            null,
            '2026-12-01 00:00:00',
            'admin',
            '',
            1,
            '{"hl":"' . $accent . '"}'
        );
    }
}
