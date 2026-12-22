<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Adapter;

use Hryvinskyi\MegaMenu\Model\Catalogue\PageCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\App\ResourceConnection;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Finds a page of the catalogue by the address the shop generated for it
 *
 * A product's address names one category when the shop puts categories into the addresses of products. It does not
 * by default, and then every category the product is sorted into is a place of the page.
 */
class PageCategories implements PageCategoriesInterface
{
    private const PRODUCTS = 'catalog_category_product';
    private const CATEGORY = 'category';
    private const PRODUCT = 'product';

    /** The longest path the shop generates an address of. */
    private const LONGEST = 255;

    /**
     * @param UrlFinderInterface $rewrites
     * @param StoreAddressInterface $addresses
     * @param ShownCategoriesInterface $roots
     * @param CategoryCollections $collections
     * @param ResourceConnection $resource
     * @param RowValues $rows
     */
    public function __construct(
        private readonly UrlFinderInterface $rewrites,
        private readonly StoreAddressInterface $addresses,
        private readonly ShownCategoriesInterface $roots,
        private readonly CategoryCollections $collections,
        private readonly ResourceConnection $resource,
        private readonly RowValues $rows
    ) {
    }

    /**
     * @inheritDoc
     */
    public function pathsOf(int $storeId, string $path): array
    {
        $request = $this->request($storeId, $path);
        $rewrite = $request === '' ? null : $this->rewrites->findOneByData([
            UrlRewrite::REQUEST_PATH => $request, UrlRewrite::STORE_ID => $storeId,
        ]);
        if ($rewrite === null || (int)$rewrite->getRedirectType() !== 0) {
            return [];
        }
        $categories = match ($rewrite->getEntityType()) {
            self::CATEGORY => [(int)$rewrite->getEntityId()],
            self::PRODUCT => $this->ofProduct($rewrite),
            default => [],
        };

        return $categories === [] ? [] : $this->places($storeId, $categories);
    }

    /**
     * Take the store view's own beginning off an address
     *
     * @param int $storeId
     * @param string $path
     * @return string '' for the home page and for an address outside the store view
     */
    private function request(int $storeId, string $path): string
    {
        $base = (string)preg_replace('~^[a-z]+://[^/]*~i', '', $this->addresses->baseUrl($storeId));
        $request = str_starts_with($path, $base) ? substr($path, strlen($base)) : '';

        return strlen(urldecode($request)) > self::LONGEST ? '' : $request;
    }

    /**
     * Get the category a product's address names, or all it is sorted into
     *
     * @param UrlRewrite $rewrite
     * @return list<int>
     */
    private function ofProduct(UrlRewrite $rewrite): array
    {
        $named = $rewrite->getMetadata()['category_id'] ?? null;
        if (is_numeric($named) && (int)$named > 0) {
            return [(int)$named];
        }
        $db = $this->resource->getConnection();

        return $this->rows->ints($db->fetchCol(
            $db->select()
                ->from($this->resource->getTableName(self::PRODUCTS), ['category_id'])
                ->where('product_id = ?', (int)$rewrite->getEntityId())
        ));
    }

    /**
     * Get the paths of the categories the store view shows
     *
     * @param int $storeId
     * @param list<int> $categories
     * @return list<list<int>>
     */
    private function places(int $storeId, array $categories): array
    {
        $collection = $this->collections->ofStoreView($storeId);
        $collection->addAttributeToFilter('is_active', '1');
        $collection->addFieldToFilter('entity_id', ['in' => $categories]);
        $root = $this->roots->rootOf($storeId);
        $db = $collection->getConnection();
        $paths = [];
        foreach ($db->fetchAll($collection->getSelect()->order('e.entity_id ASC')) as $row) {
            $ids = is_array($row) ? $this->rows->ints(explode('/', $this->rows->text($row, 'path'))) : [];
            $below = array_search($root, $ids, true);
            if ($below !== false && isset($ids[$below + 1])) {
                $paths[] = array_slice($ids, $below + 1);
            }
        }

        return $paths;
    }
}
