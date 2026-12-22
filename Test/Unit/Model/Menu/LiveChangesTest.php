<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;
use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\LoggerFake;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\TestCase;

/**
 * A change of a live menu that is stored already reaches whoever writes the menu, whatever becomes of the page cache
 */
class LiveChangesTest extends TestCase
{
    public function testTheListenersAreToldAndTheFailureIsLoggedWhenTheHeadersCannotBePurged(): void
    {
        $purger = $this->createStub(CachePurgerInterface::class);
        $purger->method('purge')->willThrowException(new \RuntimeException('The page cache does not answer.'));
        $events = $this->createMock(ManagerInterface::class);
        $events->expects(self::once())->method('dispatch')->with(
            LiveChanges::EVENT,
            ['menu_id' => 7, 'reason' => LiveChanges::PLACED, 'store_ids' => [1, 2]]
        );
        $logger = new LoggerFake();

        (new LiveChanges($purger, new MenuCacheTags(), $events, $logger))->announce(7, LiveChanges::PLACED, [2, 1, 2]);

        self::assertCount(1, $logger->entries);
    }
}
