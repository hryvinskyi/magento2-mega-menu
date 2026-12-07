<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A campaign of a live menu reaches the storefront within one run of the every-minute job, whether it was saved
 * after the menu was published or deleted while it was running
 */
#[DbIsolation(true)]
class CampaignSchedulingTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const CODE = 'mega-menu-campaign-test';
    private const CHANGES = '[{"op":"set","id":"i_sale","t":{"*":"Black Friday"}}]';
    private const STARTS = '2030-11-27 00:00:00';
    private const ENDS = '2030-12-01 00:00:00';

    protected function setUp(): void
    {
        ScheduledJobs::forgetMarks();
    }

    protected function tearDown(): void
    {
        ScheduledJobs::restoreClock();
    }

    public function testACampaignSavedAfterThePublishTakesOverWithinOneRunOfItsStart(): void
    {
        $menu = $this->menu();
        $this->publish($menu);

        Menus::versions()->saveCampaign(
            $menu->getId(),
            'Black Friday',
            Menus::parser()->parseChanges(self::CHANGES),
            self::STARTS,
            self::ENDS,
            'admin'
        );
        ScheduledJobs::at('2030-11-27 00:00:30');
        ScheduledJobs::tick();

        self::assertSame(['Home', 'Black Friday'], $this->titles($menu));
    }

    public function testACampaignDeletedWhileItRunsIsGoneWithinOneRun(): void
    {
        $menu = $this->menu();
        $campaignId = Menus::versionStore()->insertCampaign(
            $menu->getId(),
            'Black Friday',
            self::CHANGES,
            self::STARTS,
            self::ENDS,
            '2026-01-01 00:00:00',
            'admin'
        );
        $this->publish($menu);
        ScheduledJobs::at('2030-11-28 00:00:30');
        ScheduledJobs::tick();
        $during = $this->titles($menu);

        Menus::versions()->deleteCampaign($campaignId);
        ScheduledJobs::at('2030-11-28 00:01:30');
        ScheduledJobs::tick();

        self::assertSame([['Home', 'Black Friday'], ['Home', 'Sale']], [$during, $this->titles($menu)]);
    }

    /**
     * A header menu of the default store view whose draft is a bar of two items that link nowhere
     *
     * @return MenuInterface
     */
    private function menu(): MenuInterface
    {
        $kids = [
            ['id' => 'i_home', 'k' => 'item', 't' => ['*' => 'Home'], 'link' => ['k' => 'none']],
            ['id' => 'i_sale', 'k' => 'item', 't' => ['*' => 'Sale'], 'link' => ['k' => 'none']],
        ];
        $tree = Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => $kids]));

        return Menus::stored(self::CODE, 'Main menu', [self::DEFAULT_STORE_VIEW], $tree);
    }

    private function publish(MenuInterface $menu): void
    {
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
    }

    /**
     * The titles of the bar of the written menu of the default store view
     *
     * @param MenuInterface $menu
     * @return list<string>
     */
    private function titles(MenuInterface $menu): array
    {
        $document = Objects::get(WrittenDocumentsInterface::class)->document($menu->getId(), self::DEFAULT_STORE_VIEW);
        self::assertNotNull($document);

        return array_map(
            static fn (WrittenEntryInterface $entry): string => $entry->getTitle(),
            Objects::get(WrittenMenuCodec::class)->decode($document)->getEntries()
        );
    }
}
