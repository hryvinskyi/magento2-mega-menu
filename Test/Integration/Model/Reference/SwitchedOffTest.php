<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Reference;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Reference\SwitchedOffInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Cms\Api\PageRepositoryInterface;
use Magento\Cms\Model\Page;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Model\Store;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * Saving a CMS page or a category as the shop's admin does leaves the moment it was switched off, for the store views
 * it was switched off in
 */
#[DbIsolation(true)]
class SwitchedOffTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const MOMENT = '2026-11-17 15:40:00';

    #[DataFixture(PageFixture::class, ['identifier' => 'care-guide'], 'page')]
    public function testAPageOfEveryStoreViewIsOffSinceTheSaveThatSwitchedItOffUntilItIsOnAgain(): void
    {
        $this->savePage(true);
        self::assertNull($this->since('cms', 'care-guide', self::DEFAULT_STORE_VIEW));

        $this->at(self::MOMENT, fn () => $this->savePage(false));
        self::assertSame(self::MOMENT, $this->since('cms', 'care-guide', self::DEFAULT_STORE_VIEW));

        $this->savePage(true);
        self::assertNull($this->since('cms', 'care-guide', self::DEFAULT_STORE_VIEW));
    }

    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'other'),
        DataFixture(CategoryFixture::class, as: 'bags'),
    ]
    public function testACategorySwitchedOffInOneStoreViewIsOffThereAlone(): void
    {
        $id = $this->made('bags');
        $other = $this->made('other');
        $this->at(self::MOMENT, function () use ($id, $other): void {
            $category = Objects::get(CategoryRepositoryInterface::class)->get($id, $other);
            self::assertInstanceOf(Category::class, $category);
            $category->setIsActive(false)->save();
        });

        self::assertSame(self::MOMENT, $this->since('cat', (string)$id, $other));
        self::assertNull($this->since('cat', (string)$id, self::DEFAULT_STORE_VIEW));
    }

    private function savePage(bool $active): void
    {
        $pages = Objects::create(PageRepositoryInterface::class);
        $page = $pages->getById($this->made('page'));
        self::assertInstanceOf(Page::class, $page);
        $page->setData('store_id', [Store::DEFAULT_STORE_ID]);
        $page->setIsActive($active);
        $pages->save($page);
    }

    private function made(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }

    /**
     * @param callable():void $change
     */
    private function at(string $moment, callable $change): void
    {
        ScheduledJobs::at($moment);
        try {
            $change();
        } finally {
            ScheduledJobs::restoreClock();
        }
    }

    private function since(string $kind, string $reference, int $storeId): ?string
    {
        return Objects::get(SwitchedOffInterface::class)->since($kind, $reference, $storeId);
    }
}
