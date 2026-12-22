<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishRequestingInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\PublishRequestsInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * A request to publish is kept with its menu and goes with the publish it asked for, or with the menu
 */
#[DbIsolation(true)]
class PublishRequestTest extends TestCase
{
    public function testARequestIsReadBackUntilTheDraftIsPublished(): void
    {
        $id = Menus::stored('mega-menu-asked', 'Main menu', [1], Menus::tree(['i_first']))->getId();

        $left = Objects::get(PublishRequestingInterface::class)->ask($id, 'olena');
        $request = Objects::get(PublishRequestsInterface::class)->of($id);
        Objects::get(PublishingInterface::class)->publish($id, 'admin');

        self::assertSame([true, 'olena'], [$left, $request?->getAskedBy()]);
        self::assertNull(Objects::get(PublishRequestsInterface::class)->of($id));
    }

    public function testARequestIsGoneOnceTheMenuIsPlacedWhereItsDraftAskedFor(): void
    {
        $id = Menus::stored('mega-menu-asked-place', 'Main menu', [1], Menus::tree(['i_first']))->getId();
        Objects::get(PublishingInterface::class)->publish($id, 'admin');
        $manual = Menus::placement(MenuInterface::PLACE_MANUAL, [1]);
        Menus::versions()->saveDraft($id, Menus::content(Menus::tree(['i_first']), null, $manual), 'admin');
        Objects::get(PublishRequestingInterface::class)->ask($id, 'olena');

        Objects::get(MenuManagementInterface::class)->place($id, MenuInterface::PLACE_MANUAL, [1], 'console');

        self::assertNull(Objects::get(PublishRequestsInterface::class)->of($id));
    }

    public function testADeletedMenuTakesItsRequestWithIt(): void
    {
        $id = Menus::stored('mega-menu-asked-gone', 'Main menu', [1], Menus::tree(['i_first']))->getId();
        Objects::get(PublishRequestingInterface::class)->ask($id, 'olena');

        Menus::deletion()->delete($id);

        self::assertNull(Objects::get(PublishRequestsInterface::class)->of($id));
    }
}
