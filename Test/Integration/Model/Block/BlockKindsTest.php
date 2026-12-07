<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Block;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Magento\Cms\Api\BlockRepositoryInterface;
use Magento\Cms\Model\Block;
use Magento\Cms\Model\ResourceModel\Block as BlockResource;
use Magento\Cms\Test\Fixture\Block as BlockFixture;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Api\Data\StoreInterface;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The module's kinds of block as the container registers them, writing over the real tables
 */
#[DbIsolation(true)]
class BlockKindsTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;

    public function testEachOfTheModulesKindsOfBlockIsFoundByItsCode(): void
    {
        $kinds = Objects::get(BlockKinds::class);

        $codes = ['cats', 'links', 'banner', 'cms', 'filter', 'products'];

        self::assertSame($codes, array_map(static fn (string $code): string => $kinds->get($code)->getCode(), $codes));
    }

    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
        DataFixture(BlockFixture::class, ['identifier' => 'mm-promo'], as: 'enabled'),
        DataFixture(BlockFixture::class, ['identifier' => 'mm-promo-second', 'active' => false], as: 'disabled'),
    ]
    public function testACmsBlockIsWrittenForAStoreViewThatShowsItAndLeftOutOfOneWhereItIsDisabled(): void
    {
        $this->assign($this->id('enabled'), self::DEFAULT_STORE_VIEW);
        $this->assign($this->id('disabled'), $this->id('second'));
        $tree = Objects::get(TreeParserInterface::class)->parse((string)json_encode(['v' => 1, 'kids' => [[
            'id' => 'i_promo', 'k' => 'item', 't' => ['*' => 'Promo'], 'link' => ['k' => 'none'], 'sub' => 'mega',
            'kids' => [['id' => 'c_1', 'k' => 'col', 'w' => 12, 'kids' => [
                ['id' => 'b_1', 'k' => 'cms', 'ident' => 'mm-promo'],
            ]]],
        ]]]));
        $part = $tree->find('b_1');
        self::assertNotNull($part);
        $kind = Objects::get(BlockKinds::class)->get('cms');
        $contexts = Objects::get(WriteContextFactoryInterface::class);
        $second = DataFixtureStorageManager::getStorage()->get('second');
        self::assertInstanceOf(StoreInterface::class, $second);

        $written = $kind->write($part, $contexts->context(self::DEFAULT_STORE_VIEW, 'default', 1, null));
        $disabled = $kind->write(
            $part,
            $contexts->context((int)$second->getId(), (string)$second->getCode(), (int)$second->getWebsiteId(), null)
        );

        self::assertNotNull($written);
        $id = $this->id('enabled');
        self::assertSame(['cms_b_' . $id, 'cms_b_mm-promo'], $written->getCacheTags());
        self::assertNull($disabled);
    }

    /**
     * Show a block, as `mm-promo`, in one store view only
     */
    private function assign(int $blockId, int $storeId): void
    {
        $block = Objects::get(BlockRepositoryInterface::class)->getById((string)$blockId);
        self::assertInstanceOf(Block::class, $block);
        $block->setIdentifier('mm-promo');
        $block->setData('store_id', [$storeId]);
        Objects::get(BlockResource::class)->save($block);
    }

    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
