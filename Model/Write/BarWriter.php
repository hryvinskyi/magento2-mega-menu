<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\LinksWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;

/**
 * Turns the top level of a tree into the entries one store view shows in the bar, and writes nothing under them
 *
 * The parts of the top level are written by the same rules as in a whole menu — what is unavailable or empty is left
 * out, titles come from the store view — and a category group still holds the categories it stands for. What opens
 * under an item is not written at all, so none of the blocks of a panel asks the shop for anything. Nothing is
 * stored and no head is worked out: there is no document to store.
 */
class BarWriter
{
    /**
     * @param StoreViewScopeInterface $storeViews
     * @param WriteContextFactoryInterface $contexts
     * @param BarCategories $barCategories
     * @param WriteSession $session
     * @param LinksWriterInterface $links Writes a top level without what opens under its items
     */
    public function __construct(
        private readonly StoreViewScopeInterface $storeViews,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly BarCategories $barCategories,
        private readonly WriteSession $session,
        private readonly LinksWriterInterface $links
    ) {
    }

    /**
     * The entries of the bar of a tree, as one store view shows them
     *
     * @param TreeInterface $tree
     * @param int $storeId
     * @return list<WrittenEntryInterface>
     * @throws InvalidExpressionException When a display rule the tree holds is not one about a visit
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function bar(TreeInterface $tree, int $storeId): array
    {
        $context = $this->contexts->context(
            $storeId,
            $this->storeViews->codeOf($storeId),
            $this->storeViews->websiteOf($storeId),
            null
        );
        $parts = $tree->getParts();
        $this->session->start($this->barCategories->of($parts, $context));

        return $this->links->entries($parts, $context);
    }
}
