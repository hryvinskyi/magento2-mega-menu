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
 * Of two saves of one menu's draft made against the revision both read, only the first is stored
 *
 * The revision travels with the draft, the check and the write happen with the menu's row locked inside one
 * transaction, and the refused save leaves the table holding what the first one stored. A fake store would show
 * the comparison; only the real table shows the revision read and written in one turn.
 */
class DraftRevisionTest extends TestCase
{
    #[DbIsolation(true)]
    public function testASecondSaveAgainstTheRevisionBothReadIsRefusedAndTheFirstSaveStands(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');
        $read = Menus::versions()->draftOf($menu->getId())->getRevision();

        $first = Menus::versions()->saveDraft($menu->getId(), Menus::tree(['i_a']), 'anna', $read);
        $refusal = null;
        try {
            Menus::versions()->saveDraft($menu->getId(), Menus::tree(['i_b']), 'bob', $read);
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
            [$read + 1, ['i_a'], 'anna', $read + 1],
            [$draft->getRevision(), $draft->getTree()?->getIds(), $draft->getSavedBy(), $first->getRevision()],
            'the draft holds what the first save stored, one revision on, and that revision was answered to it'
        );
    }
}
