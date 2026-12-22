<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Plugin;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDeletionInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDocumentsInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuCodec;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ScheduledJobs;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\Catalog\Test\Fixture\Category as CategoryFixture;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\Model\AbstractModel;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use Magento\TestFramework\Fixture\DbIsolation;
use Magento\TestFramework\TestCase\AbstractBackendController;

/**
 * A change a person sends from the admin is in the written menu once the admin has answered, with no scheduled job
 * run
 *
 * The save commits, as an admin's does; the test removes the menu it made.
 */
#[AppArea('adminhtml'), AppIsolation(true), DbIsolation(false)]
class FollowChangesAfterResponseTest extends AbstractBackendController
{
    private const STORE_VIEW = 1;

    /**
     * @var int|null
     */
    private ?int $menuId = null;

    protected function setUp(): void
    {
        parent::setUp();
        ScheduledJobs::forgetMarks();
    }

    protected function tearDown(): void
    {
        if ($this->menuId !== null) {
            Objects::get(MenuDeletionInterface::class)->delete($this->menuId);
        }
        ScheduledJobs::forgetMarks();
        parent::tearDown();
    }

    #[
        Config('hryvinskyi_mega_menu/catalog/empty', 'show'),
        DataFixture(CategoryFixture::class, ['name' => 'Bags', 'url_key' => 'mm-answer-bags%uniqid%'], as: 'bags'),
        DataFixture(CategoryFixture::class, ['name' => 'Shoes', 'url_key' => 'mm-answer-shoes%uniqid%'], as: 'shoes'),
    ]
    public function testACategorySwitchedOffInTheAdminIsOffTheMenuOnceTheAdminAnswered(): void
    {
        $before = $this->publishedTitlesOf('bags', 'shoes');

        $request = $this->getRequest();
        self::assertInstanceOf(HttpRequest::class, $request);
        $request->setMethod(HttpRequest::METHOD_POST);
        $request->setParam('id', $this->id('bags'));
        $request->setPostValue([
            'entity_id' => (string)$this->id('bags'),
            'store_id' => '0',
            'name' => 'Bags',
            'is_active' => '0',
            'include_in_menu' => '1',
            'use_config' => ['available_sort_by' => '1', 'default_sort_by' => '1'],
        ]);
        $this->dispatch('backend/catalog/category/save');

        self::assertSame([['Bags', 'Shoes'], ['Shoes']], [$before, $this->titles()]);
    }

    /**
     * Publish a menu whose bar links categories, and get the titles written
     *
     * @param string ...$categories fixture names
     * @return list<string>
     */
    private function publishedTitlesOf(string ...$categories): array
    {
        $menu = Menus::stored('mega-menu-answer-test', 'Main menu', [self::STORE_VIEW], Menus::parser()->parse(
            (string)json_encode(['v' => 1, 'kids' => array_map(
                fn (string $category): array => [
                    'id' => 'i_' . $category,
                    'k' => 'item',
                    'link' => ['k' => 'cat', 'id' => $this->id($category)],
                ],
                array_values($categories)
            )])
        ));
        $this->menuId = $menu->getId();
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');

        return $this->titles();
    }

    /**
     * @return list<string>
     */
    private function titles(): array
    {
        $document = Objects::get(WrittenDocumentsInterface::class)->document((int)$this->menuId, self::STORE_VIEW);
        self::assertNotNull($document);

        return array_map(
            static fn (WrittenEntryInterface $entry): string => $entry->getTitle(),
            Objects::get(WrittenMenuCodec::class)->decode($document)->getEntries()
        );
    }

    private function id(string $fixture): int
    {
        $category = DataFixtureStorageManager::getStorage()->get($fixture);
        self::assertInstanceOf(AbstractModel::class, $category);
        $id = $category->getId();
        self::assertIsNumeric($id);

        return (int)$id;
    }
}
