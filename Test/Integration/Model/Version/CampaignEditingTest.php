<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\CampaignChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionEditingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\VersionLifecycleInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A campaign edited as a whole tree is stored as its own changes and laid back over the regular menu as that tree,
 * an added part included; a published version restored becomes the draft
 *
 * Only the container shows the operations that pool registers, the tree parser the added part is read through and
 * the version table the changes are kept in, together.
 */
#[DbIsolation(true)]
class CampaignEditingTest extends TestCase
{
    public function testACampaignSavedFromAnEditedTreeGivesThatTreeBackOverTheRegularMenuWithItsAddedPart(): void
    {
        $regular = Menus::tree(['i_home', 'i_sale']);
        $menu = Menus::stored('mega-menu-campaign-editing', 'Main menu', [], $regular);
        $edited = Menus::parser()->parse((string)json_encode(['v' => 1, 'kids' => [
            ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']],
            ['id' => 'i_gifts', 'k' => 'item', 't' => ['*' => 'Gifts'], 'link' => ['k' => 'none'], 'sub' => 'drop',
                'kids' => [['id' => 'i_cards', 'k' => 'item', 't' => ['*' => 'Gift cards'], 'link' => ['k' => 'none']]]],
        ]]));

        $saved = Objects::get(VersionEditingInterface::class)->saveCampaign(
            $menu->getId(),
            'Gifting',
            Objects::get(CampaignChangesInterface::class)->between($regular, $edited),
            null,
            null,
            'admin'
        );
        $laidOver = Objects::get(TreeChangesInterface::class)->apply(
            $regular,
            Menus::versions()->get($saved->getId())->getChanges()
        );

        self::assertSame(Menus::parser()->print($edited), Menus::parser()->print($laidOver));
    }

    public function testARestoredPublishedVersionIsTheDraftAgainAndNamesItsNumberUntilTheNextSave(): void
    {
        $menu = Menus::stored('mega-menu-restore', 'Main menu', [1], Menus::tree(['i_first']));
        $published = Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
        $edited = Menus::versions()->saveDraft($menu->getId(), Menus::content(Menus::tree(['i_second'])), 'admin');

        $draft = Objects::get(VersionLifecycleInterface::class)->restoreAsDraft(
            $published->getId(),
            $edited->getRevision(),
            'admin'
        );

        self::assertSame(
            [['i_first'], ['i_first']],
            [$draft->getTree()?->getIds(), Menus::versions()->draftOf($menu->getId())->getTree()?->getIds()]
        );
        $restoredFrom = Menus::versions()->draftOf($menu->getId())->getRestoredFrom();
        Menus::versions()->saveDraft($menu->getId(), Menus::content(Menus::tree(['i_third'])), 'admin');
        self::assertSame(
            [1, null],
            [$restoredFrom, Menus::versions()->draftOf($menu->getId())->getRestoredFrom()]
        );
    }
}
