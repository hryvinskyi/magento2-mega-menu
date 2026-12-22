<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A menu's versions kept in the real table: its one draft, and what differs from the regular version in effect
 */
class VersionStorageTest extends TestCase
{
    #[DbIsolation(true)]
    public function testTheDraftStaysOneDraftWhenSavedAndGoesWithItsMenu(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');

        Menus::versions()->saveDraft($menu->getId(), Menus::content(Menus::tree(['i_a'])), 'admin');
        Menus::versions()->saveDraft($menu->getId(), Menus::content(Menus::tree(['i_a', 'i_b'])), 'editor');

        $versions = Menus::versions()->listOf($menu->getId());
        self::assertCount(1, $versions);
        self::assertSame(VersionInterface::KIND_DRAFT, $versions[0]->getKind());
        self::assertSame(['i_a', 'i_b'], $versions[0]->getTree()?->getIds());
        self::assertSame('editor', $versions[0]->getSavedBy());
        self::assertSame('editor', Menus::repository()->get($menu->getId())->getUpdatedBy());

        Menus::deletion()->delete($menu->getId());

        $this->expectException(NoSuchEntityException::class);
        Menus::versions()->get($versions[0]->getId());
    }

    #[DbIsolation(true)]
    public function testUnpublishedChangesCountWhatDiffersFromTheRegularVersionInEffect(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [], Menus::tree(['i_a', 'i_b']));
        $neverPublished = Menus::versions()->unpublishedChanges($menu->getId());

        Menus::versionStore()->insertRegular(
            $menu->getId(),
            1,
            Menus::parser()->print(Menus::tree(['i_a'])),
            Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );

        self::assertSame(0, $neverPublished);
        self::assertSame(1, Menus::versions()->unpublishedChanges($menu->getId()));
    }
}
