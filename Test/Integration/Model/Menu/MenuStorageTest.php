<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Menu;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Magento\Framework\DB\Adapter\DuplicateException;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Menus kept in the real tables and read back through the repository
 */
class MenuStorageTest extends TestCase
{
    #[
        DbIsolation(true),
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second')
    ]
    public function testAMenuIsReadBackWithItsStoreViewsByIdAndByIdentifierAndTheListIsOrderedByName(): void
    {
        $second = DataFixtureStorageManager::getStorage()->get('second');
        self::assertInstanceOf(StoreInterface::class, $second);
        $secondId = (int)$second->getId();
        $zeta = Menus::stored('zeta-menu', 'Zeta menu', [$secondId, 1]);
        $alpha = Menus::stored('alpha-menu', 'Alpha menu');

        $byId = Menus::repository()->get($zeta->getId());
        $byCode = Menus::repository()->getByCode('zeta-menu');
        $storeIds = $byId->getStoreIds();
        sort($storeIds);

        self::assertSame([1, $secondId], $storeIds);
        self::assertSame($zeta->getId(), $byCode->getId());
        self::assertSame($byId->getStoreIds(), $byCode->getStoreIds());
        self::assertSame([], Menus::repository()->get($alpha->getId())->getStoreIds());
        $ours = array_values(array_filter(
            Menus::repository()->getList(),
            static fn (MenuInterface $menu): bool => in_array($menu->getId(), [$zeta->getId(), $alpha->getId()], true)
        ));
        self::assertSame(
            ['Alpha menu', 'Zeta menu'],
            array_map(static fn (MenuInterface $menu): string => $menu->getName(), $ours)
        );
    }

    #[DbIsolation(true)]
    public function testASecondMenuWithTheSameIdentifierIsRefusedByTheDatabase(): void
    {
        Menus::stored('main-menu', 'Main menu');

        try {
            Menus::stored('main-menu', 'Main  menu');
            self::fail('The second menu was stored.');
        } catch (MenuRefusedException $refusal) {
            self::assertSame(MenuRefusal::IdentifierTaken, $refusal->getReason());
            self::assertSame('main-menu', $refusal->getIdentifier());
            self::assertInstanceOf(DuplicateException::class, $refusal->getPrevious());
        }
    }
}
