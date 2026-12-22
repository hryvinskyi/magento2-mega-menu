<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product;

use Hryvinskyi\MegaMenu\Model\Catalogue\ProductGlimpsesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Product\RightNowInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\ProductsRightNowInterface;
use Hryvinskyi\MegaMenuApi\Api\Product\RightNowRefusal;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Asks a product source what a products block of a menu's draft would show today, with the facts a write of the
 * menu for the store view gives it, and names the products it chooses in that store view
 *
 * The whole catalogue of a store view is its root category, as a block that takes its products from the top of the
 * catalogue reads it. A product the source chooses and the store view cannot name is left out; the others keep the
 * source's order.
 */
class ProductsRightNow implements ProductsRightNowInterface
{
    /**
     * @param DraftStoreInterface $drafts
     * @param StoreViewScopeInterface $storeViews
     * @param WriteContextFactoryInterface $contexts
     * @param ProductSources $sources
     * @param ShownCategoriesInterface $categories
     * @param ProductGlimpsesInterface $glimpses
     * @param RightNowFactoryInterface $answers
     */
    public function __construct(
        private readonly DraftStoreInterface $drafts,
        private readonly StoreViewScopeInterface $storeViews,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly ProductSources $sources,
        private readonly ShownCategoriesInterface $categories,
        private readonly ProductGlimpsesInterface $glimpses,
        private readonly RightNowFactoryInterface $answers
    ) {
    }

    /**
     * @inheritDoc
     */
    public function of(int $menuId, int $storeId, string $source, ?int $categoryId, int $count): RightNowInterface
    {
        if ($this->drafts->draftOf($menuId) === null) {
            throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        }
        if (!$this->sources->has($source)) {
            return $this->answers->rightNow([], RightNowRefusal::UnknownSource);
        }
        $context = $this->contexts->context(
            $storeId,
            $this->storeViews->codeOf($storeId),
            $this->storeViews->websiteOf($storeId),
            null
        );
        $ids = $this->sources->get($source)->productIds(
            $context,
            $categoryId ?? $this->categories->rootOf($storeId),
            $count
        );
        $named = $this->glimpses->of($storeId, $ids);
        $products = [];
        foreach ($ids as $id) {
            if (isset($named[$id])) {
                $products[] = $named[$id];
            }
        }

        return $this->answers->rightNow($products, null);
    }
}
