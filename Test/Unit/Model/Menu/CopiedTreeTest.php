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
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A copy of a menu starts from the tree live now, or from the menu's draft when it was never published
 */
class CopiedTreeTest extends TestCase
{
    private const NOW = '2026-12-04 10:00:00';

    /**
     * @return array<string, array{bool, string}>
     */
    public static function sources(): array
    {
        return [
            'a menu with a regular version in effect now' => [true, 'i_live'],
            'a menu never published' => [false, 'i_draft'],
        ];
    }

    #[DataProvider('sources')]
    public function testACopyStartsFromTheTreeLiveNowOrFromTheDraft(bool $published, string $partId): void
    {
        $regulars = $this->createStub(RegularStoreInterface::class);
        $regulars->method('regularsOf')->willReturnMap([
            [7, $published ? [$this->version(VersionInterface::KIND_REGULAR, 'i_live')] : []],
        ]);
        $drafts = $this->createStub(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturnMap([[7, $this->version(VersionInterface::KIND_DRAFT, 'i_draft')]]);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')));

        $tree = (new CopiedTree($drafts, new CurrentRegular($regulars, new LiveVersionRule(), $clock)))->of(7);

        self::assertSame([$partId], $tree->getIds());
    }

    private function version(string $kind, string $partId): VersionInterface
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
            ''
        );
    }
}
