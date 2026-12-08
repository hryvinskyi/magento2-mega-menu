<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Version;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuStampInterface;
use Hryvinskyi\MegaMenu\Model\Version\DraftSaving;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransactionFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu's draft is replaced only by a save made against the revision the draft holds now
 *
 * Two people editing one menu each read a revision with the tree; the one whose revision the draft no longer holds
 * is refused and nothing of theirs is stored, so neither of them overwrites the other without being told. A save
 * that names no revision replaces the draft whatever it holds, which is how the shop's own work saves one.
 */
class DraftSavingTest extends TestCase
{
    private const MENU = 7;
    private const SAVED_AT = '2026-12-07 10:00:00';

    /**
     * @return array<string, array{int|null}>
     */
    public static function acceptedSaves(): array
    {
        return [
            'the revision the draft holds' => [3],
            'no revision at all' => [null],
        ];
    }

    #[DataProvider('acceptedSaves')]
    public function testAnAcceptedSaveStoresTheTreeAndLeavesTheDraftOneRevisionOn(?int $revision): void
    {
        $tree = $this->tree();
        $drafts = $this->createMock(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturnOnConsecutiveCalls(self::aDraft(3), self::aDraft(4));
        $drafts->expects(self::once())->method('replaceDraft')
            ->with(self::MENU, F::parser()->print($tree), self::SAVED_AT, 'anna', 4);
        $stamps = $this->createMock(MenuStampInterface::class);
        $stamps->expects(self::once())->method('touch')->with(self::MENU, 'anna');

        $saved = $this->saving($drafts, true, $stamps)->save(self::MENU, $tree, 'anna', $revision);

        self::assertSame(4, $saved->getRevision());
    }

    /**
     * @return array<string, array{class-string<\Throwable>, bool, VersionInterface|null, int}>
     */
    public static function refusedSaves(): array
    {
        return [
            'a revision the draft no longer holds' => [StaleDraftException::class, true, self::aDraft(3), 2],
            'a menu that is gone' => [NoSuchEntityException::class, false, null, 3],
            'a menu with no draft' => [NoSuchEntityException::class, true, null, 3],
        ];
    }

    /**
     * @param class-string<\Throwable> $refusal
     */
    #[DataProvider('refusedSaves')]
    public function testARefusedSaveStoresNothingAndLeavesTheMenuUntouched(
        string $refusal,
        bool $menuFound,
        ?VersionInterface $draft,
        int $revision
    ): void {
        $drafts = $this->createMock(DraftStoreInterface::class);
        $drafts->method('draftOf')->willReturn($draft);
        $drafts->expects(self::never())->method('replaceDraft');
        $stamps = $this->createMock(MenuStampInterface::class);
        $stamps->expects(self::never())->method('touch');

        $this->expectException($refusal);

        $this->saving($drafts, $menuFound, $stamps)->save(self::MENU, $this->tree(), 'anna', $revision);
    }

    /**
     * The draft saving over the stores a test gives it, with the real printer and a clock that stands still
     *
     * @param DraftStoreInterface $drafts
     * @param bool $menuFound Whether the menu's row is there to lock
     * @param MenuStampInterface $stamps
     * @return DraftSaving
     */
    private function saving(
        DraftStoreInterface $drafts,
        bool $menuFound,
        MenuStampInterface $stamps
    ): DraftSaving {
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturn($menuFound);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable(self::SAVED_AT, new \DateTimeZone('UTC')));

        return new DraftSaving(new TransactionFake(), $locks, $drafts, $stamps, F::parser(), $clock);
    }

    /**
     * A tree with one item of the bar
     *
     * @return TreeInterface
     */
    private function tree(): TreeInterface
    {
        return F::parser()->parse(F::menu([F::item('i_a')]));
    }

    /**
     * The draft of the menu, at a revision
     *
     * @param int $revision
     * @return VersionInterface
     */
    private static function aDraft(int $revision): VersionInterface
    {
        return (new MenuFactoryFake())->version(
            12,
            self::MENU,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            F::menu([F::item('i_a')]),
            null,
            null,
            null,
            null,
            self::SAVED_AT,
            'anna',
            '',
            $revision
        );
    }
}
