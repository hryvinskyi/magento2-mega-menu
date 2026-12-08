<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Reference;

use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkSearchInterface;
use Magento\Catalog\Api\CategoryRepositoryInterface;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\ResourceModel\Category as CategoryResource;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Cms\Test\Fixture\Page as PageFixture;
use Magento\Framework\Model\AbstractModel;
use Magento\Store\Test\Fixture\Store as StoreFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureBeforeTransaction;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

/**
 * The search over everything a menu can link to, run against the real catalogue and the real CMS pages
 */
#[DbIsolation(true)]
class LinkSearchTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;
    private const FIRST_PAGE = 1;
    private const WORDS = 'mmsearch';

    #[
        DataFixtureBeforeTransaction(StoreFixture::class, as: 'second'),
        DataFixture(CategoryFixture::class, ['name' => 'Mmsearch women'], as: 'women'),
        DataFixture(
            CategoryFixture::class,
            ['parent_id' => '$women.id$', 'name' => 'Mmsearch bags'],
            as: 'bags'
        ),
        DataFixture(PageFixture::class, ['identifier' => 'mmsearch-page', 'title' => 'Mmsearch help']),
    ]
    public function testAThingIsFoundByItsNameInTheStoreViewAskedAboutUnderTheNameThatStoreViewGivesIt(): void
    {
        $second = $this->id('second');
        $this->renameInStoreView($this->id('bags'), $second, 'Mmsearch Taschen');

        $here = $this->found(self::DEFAULT_STORE_VIEW);
        $there = $this->found($second);

        self::assertSame(
            [
                ['cat', ['k' => 'cat', 'id' => $this->id('bags')], 'Mmsearch bags', 'Mmsearch women'],
                ['cat', ['k' => 'cat', 'id' => $this->id('women')], 'Mmsearch women', ''],
                ['cms', ['k' => 'cms', 'id' => 'mmsearch-page'], 'Mmsearch help', 'mmsearch-page'],
            ],
            $here
        );
        self::assertContains(
            ['cat', ['k' => 'cat', 'id' => $this->id('bags')], 'Mmsearch Taschen', 'Mmsearch women'],
            $there
        );
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Mmsearch one'], as: 'one'),
        DataFixture(CategoryFixture::class, ['name' => 'Mmsearch two'], as: 'two'),
    ]
    public function testEachPageOfTheMatchesHoldsItsOwnAndOnlyTheLastSaysNoMoreFollow(): void
    {
        $search = Objects::get(LinkSearchInterface::class);

        $first = $search->find(self::WORDS, self::DEFAULT_STORE_VIEW, self::FIRST_PAGE, 1);
        $second = $search->find(self::WORDS, self::DEFAULT_STORE_VIEW, self::FIRST_PAGE + 1, 1);

        self::assertSame(
            [[['Mmsearch one'], true], [['Mmsearch two'], false]],
            [
                [$this->names($first->getMatches()), $first->hasMore()],
                [$this->names($second->getMatches()), $second->hasMore()],
            ]
        );
    }

    #[
        DataFixture(
            CategoryFixture::class,
            ['name' => 'Mmsearch hidden', 'is_active' => false],
            as: 'hidden'
        ),
        DataFixture(PageFixture::class, ['identifier' => 'mmsearch-off', 'title' => 'Mmsearch off', 'active' => false]),
        DataFixture(CategoryFixture::class, ['name' => 'Mmsearch shown'], as: 'shown'),
    ]
    public function testAThingTheStoreViewDoesNotShowIsNotOfferedToBeLinkedTo(): void
    {
        self::assertSame(['Mmsearch shown'], $this->names($this->matchesOf(self::DEFAULT_STORE_VIEW)));
    }

    #[
        DataFixture(CategoryFixture::class, ['name' => 'Mmsearch 50% off'], as: 'half'),
        DataFixture(CategoryFixture::class, ['name' => 'Mmsearch 5000 off'], as: 'many'),
    ]
    public function testWordsHoldingWhatTheDatabaseReadsAsAWildcardAreLookedForAsTheyWereTyped(): void
    {
        $found = Objects::get(LinkSearchInterface::class)
            ->find('50% off', self::DEFAULT_STORE_VIEW, self::FIRST_PAGE, 20);

        self::assertSame(['Mmsearch 50% off'], $this->names($found->getMatches()));
    }

    /**
     * What the search answers for a store view: the kind, the reference, the name and the path of each match
     *
     * @param int $storeId
     * @return list<array{string, array<string, string|int>, string, string}>
     */
    private function found(int $storeId): array
    {
        return array_map(
            static fn (ReferenceMatchInterface $match): array => [
                $match->getKind(),
                $match->getReference(),
                $match->getName(),
                $match->getPath(),
            ],
            $this->matchesOf($storeId)
        );
    }

    /**
     * The matches of a search for the words of these tests
     *
     * @param int $storeId
     * @return list<ReferenceMatchInterface>
     */
    private function matchesOf(int $storeId): array
    {
        return Objects::get(LinkSearchInterface::class)
            ->find(self::WORDS, $storeId, self::FIRST_PAGE, 20)
            ->getMatches();
    }

    /**
     * The names of some matches, in their order
     *
     * @param list<ReferenceMatchInterface> $matches
     * @return list<string>
     */
    private function names(array $matches): array
    {
        return array_map(static fn (ReferenceMatchInterface $match): string => $match->getName(), $matches);
    }

    /**
     * Give a category another name in one store view
     *
     * @param int $categoryId
     * @param int $storeId
     * @param string $name
     * @return void
     */
    private function renameInStoreView(int $categoryId, int $storeId, string $name): void
    {
        $category = Objects::get(CategoryRepositoryInterface::class)->get($categoryId, $storeId);
        self::assertInstanceOf(Category::class, $category);
        $category->setStoreId($storeId);
        $category->setName($name);
        Objects::get(CategoryResource::class)->save($category);
    }

    /**
     * The id of a fixture's row
     *
     * @param string $fixture
     * @return int
     */
    private function id(string $fixture): int
    {
        $object = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $object);
        $id = $object->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
