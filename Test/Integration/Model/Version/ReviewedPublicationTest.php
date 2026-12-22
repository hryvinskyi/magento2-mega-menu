<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenu\Model\Menu\MenuLockInterface;
use Hryvinskyi\MegaMenu\Model\Version\Publishing;
use Hryvinskyi\MegaMenu\Model\Version\ScheduledPublishing;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishingScheduleInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[DbIsolation(true)]
class ReviewedPublicationTest extends TestCase
{
    /**
     * @return array<string, array{string|null}>
     */
    public static function publicationTimes(): array
    {
        return [
            'publish now' => [null],
            'replace the scheduled publication' => ['2099-06-02 10:00:00 UTC'],
        ];
    }

    #[DataProvider('publicationTimes')]
    public function testASaveWhileWaitingForTheMenuLockLeavesThePendingPublicationIntact(?string $at): void
    {
        $id = Menus::stored('main-menu', 'Main menu', [], Menus::tree(['i_sale']))->getId();
        $schedule = Objects::get(PublishingScheduleInterface::class);
        $pending = $schedule->publishAt($id, new \DateTimeImmutable('2099-06-01 10:00:00 UTC'), 'anna');
        $reviewed = Menus::versions()->draftOf($id)->getRevision();
        $locks = $this->createStub(MenuLockInterface::class);
        $locks->method('lock')->willReturnCallback(static function (int $menuId): bool {
            Menus::versions()->saveDraft($menuId, Menus::content(Menus::tree(['i_new'])), 'bob');

            return Objects::get(MenuLockInterface::class)->lock($menuId);
        });

        try {
            if ($at === null) {
                Objects::create(Publishing::class, ['menuLocks' => $locks])->publish($id, 'anna', '', $reviewed);
            } else {
                Objects::create(ScheduledPublishing::class, ['menuLocks' => $locks])
                    ->publishAt($id, new \DateTimeImmutable($at), 'anna', '', $reviewed);
            }
            self::fail('A draft saved while waiting for the menu lock was published without review.');
        } catch (StaleDraftException) {
            self::assertSame($pending->getId(), $schedule->pendingOf($id)?->getId());
            self::assertNull(Menus::versions()->regularInEffect($id));
            self::assertSame(['i_new'], Menus::versions()->draftOf($id)->getTree()?->getIds());
        }
    }
}
