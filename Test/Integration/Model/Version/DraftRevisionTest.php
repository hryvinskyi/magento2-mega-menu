<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenuApi\Api\Exception\StaleDraftException;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Of two saves of one menu's draft made against the revision both read, only the first is stored, its Design with
 * its tree
 *
 * The revision travels with the draft, the check and the write happen with the menu's row locked inside one
 * transaction, and the refused save leaves the table holding what the first one stored. A fake store would show
 * the comparison; only the real table shows the revision read and written in one turn.
 */
class DraftRevisionTest extends TestCase
{
    #[DbIsolation(true)]
    public function testASecondSaveAgainstTheRevisionBothReadIsRefusedAndTheFirstSaveStandsWithItsDesign(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');
        $read = Menus::versions()->draftOf($menu->getId())->getRevision();

        $first = Menus::versions()->saveDraft(
            $menu->getId(),
            Menus::content(Menus::tree(['i_a']), Menus::design(['hl' => '#7a4b1f'])),
            'anna',
            $read
        );
        $refusal = null;
        try {
            Menus::versions()->saveDraft(
                $menu->getId(),
                Menus::content(Menus::tree(['i_b']), Menus::design(['hl' => '#2f5d50'])),
                'bob',
                $read
            );
        } catch (StaleDraftException $thrown) {
            $refusal = $thrown;
        }

        $draft = Menus::versions()->draftOf($menu->getId());
        self::assertInstanceOf(
            StaleDraftException::class,
            $refusal,
            'the second save against the revision both read is refused'
        );
        self::assertSame(
            [$read + 1, ['i_a'], '#7a4b1f', 'anna', $read + 1],
            [
                $draft->getRevision(),
                $draft->getTree()?->getIds(),
                $draft->getDesign()?->getAccent(),
                $draft->getSavedBy(),
                $first->getRevision(),
            ],
            'the draft holds the tree and the Design the first save stored, one revision on, and that revision was '
            . 'answered to it'
        );
    }
}
