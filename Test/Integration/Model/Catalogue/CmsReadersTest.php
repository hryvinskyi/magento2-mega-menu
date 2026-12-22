<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Catalogue;

use Hryvinskyi\MegaMenu\Model\Catalogue\CmsBlockReaderInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageReaderInterface;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Cms\Model\ResourceModel\Page as PageResource;
use Magento\Cms\Test\Fixture\Block as BlockFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\Store;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * CMS pages and blocks read from the real tables, as each store view shows them
 */
#[DbIsolation(true)]
class CmsReadersTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;

    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
        DataFixture(PageFixture::class, ['identifier' => 'mm-open', 'title' => 'Open']),
        DataFixture(PageFixture::class, ['identifier' => 'mm-closed', 'title' => 'Closed', 'active' => false]),
        DataFixture(PageFixture::class, ['identifier' => 'mm-elsewhere'], as: 'elsewhere'),
    ]
    public function testAPageIsFoundInTheStoreViewsItIsAssignedToAndTellsWhetherItIsSwitchedOn(): void
    {
        $this->assignPageTo($this->id('elsewhere'), $this->id('second'));
        $pages = Objects::get(PageReaderInterface::class);

        $open = $pages->get(self::DEFAULT_STORE_VIEW, 'mm-open');

        self::assertNotNull($open);
        self::assertSame('Open', $open->getTitle());
        self::assertStringEndsWith('/mm-open', $open->getUrl());
        self::assertTrue($open->isActive());
        $closed = $pages->get(self::DEFAULT_STORE_VIEW, 'mm-closed');
        self::assertNotNull($closed);
        self::assertSame(['Closed', false], [$closed->getTitle(), $closed->isActive()]);
        self::assertNull($pages->get(self::DEFAULT_STORE_VIEW, 'mm-elsewhere'));
        $there = $pages->get($this->id('second'), 'mm-elsewhere');
        self::assertNotNull($there);
        self::assertSame('mm-elsewhere', $there->getIdentifier());
        self::assertSame(
            ['a disabled page' => true, 'no page' => false],
            ['a disabled page' => $pages->existsAnywhere('mm-closed'), 'no page' => $pages->existsAnywhere('mm-none')]
        );
    }

    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
        DataFixture(PageFixture::class, ['identifier' => 'mm-fair', 'title' => 'Fair for all'], as: 'all'),
        DataFixture(PageFixture::class, ['identifier' => 'mm-there', 'title' => 'There', 'active' => false], as: 'own'),
    ]
    public function testOfTwoPagesWithOneIdentifierTheOneThatIsSwitchedOnIsTheStoreViewsPage(): void
    {
        $this->assignPageTo($this->id('all'), Store::DEFAULT_STORE_ID);
        $this->assignPageTo($this->id('own'), $this->id('second'));
        $this->writeIdentifier($this->id('own'), 'mm-fair');

        $page = Objects::get(PageReaderInterface::class)->get($this->id('second'), 'mm-fair');

        self::assertNotNull($page);
        self::assertSame(['Fair for all', true], [$page->getTitle(), $page->isActive()]);
    }

    #[
        DataFixture(BlockFixture::class, ['identifier' => 'mm-promo'], as: 'promo'),
        DataFixture(BlockFixture::class, ['identifier' => 'mm-old', 'active' => false]),
    ]
    public function testAnEnabledBlockAssignedToTheStoreViewIsFoundByItsRowIdAndADisabledOneIsNot(): void
    {
        $blocks = Objects::get(CmsBlockReaderInterface::class);

        self::assertSame(
            ['enabled' => $this->id('promo'), 'disabled' => null],
            [
                'enabled' => $blocks->idOf(self::DEFAULT_STORE_VIEW, 'mm-promo'),
                'disabled' => $blocks->idOf(self::DEFAULT_STORE_VIEW, 'mm-old'),
            ]
        );
    }

    private function assignPageTo(int $pageId, int $storeId): void
    {
        $page = Objects::get(PageRepositoryInterface::class)->getById($pageId);
        self::assertInstanceOf(Page::class, $page);
        $page->setData('store_id', [$storeId]);
        Objects::get(PageResource::class)->save($page);
    }

    /**
     * Give a page an identifier another page of its store view has, which a save of the page refuses
     */
    private function writeIdentifier(int $pageId, string $identifier): void
    {
        $database = Objects::get(ResourceConnection::class);
        $database->getConnection()->update(
            $database->getTableName('cms_page'),
            ['identifier' => $identifier],
            ['page_id = ?' => $pageId]
        );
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
