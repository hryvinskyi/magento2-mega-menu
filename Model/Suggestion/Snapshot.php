<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\MenuVersionsInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * @phpstan-type Basis array{revision:int,baseKey:string,baseId:int,draft:VersionInterface,tree:TreeInterface,
 *     base:TreeInterface,fingerprint:string}
 */
class Snapshot
{
    /**
     * @param MenuVersionsInterface $versions
     * @param ReviewStore $reviews
     * @param DefaultStoreViewInterface $defaults
     * @param TreeParserInterface $parser
     */
    public function __construct(
        private readonly MenuVersionsInterface $versions,
        private readonly ReviewStore $reviews,
        private readonly DefaultStoreViewInterface $defaults,
        private readonly TreeParserInterface $parser
    ) {
    }

    /**
     * Use the default view only when the draft has no placement.
     *
     * @param int $menuId
     * @return list<int>
     */
    public function storesOf(int $menuId): array
    {
        return $this->eligibleViews($this->versions->draftOf($menuId));
    }

    /**
     * Resolve placement before filtering inactive views.
     *
     * @param VersionInterface $draft
     * @return list<int>
     */
    private function eligibleViews(VersionInterface $draft): array
    {
        $stores = $draft->getPlacement()?->getStoreIds() ?? [];
        return $this->reviews->active($stores ?: [$this->defaults->defaultStoreId()]);
    }

    /**
     * Read the draft and the effective base used to compare and save each proposal.
     *
     * @param int $menuId
     * @param int $storeId
     * @return Basis
     */
    public function read(int $menuId, int $storeId): array
    {
        return $this->available($menuId, $storeId)
            ?? throw new NoSuchEntityException(__('This store view is unavailable.'));
    }

    /**
     * Placement and active views can change between enqueueing, claiming and finishing work.
     *
     * @param int $menuId
     * @param int $storeId
     * @return Basis|null
     */
    public function available(int $menuId, int $storeId): ?array
    {
        $draft = $this->versions->draftOf($menuId);
        if ($storeId < 1 || !in_array($storeId, $this->eligibleViews($draft), true)) {
            return null;
        }
        $regular = $this->versions->regularInEffect($menuId) ?? $draft;
        $tree = $draft->getTree() ?? throw new \LogicException();
        $base = $regular->getTree() ?? throw new \LogicException();
        return [
            'draft' => $draft, 'tree' => $tree, 'base' => $base, 'baseId' => $regular->getId(),
            'revision' => $draft->getRevision(), 'baseKey' => $this->versions->campaignBaseKey($regular),
            'fingerprint' => hash('sha256', $this->parser->print($tree) . "\n" . $this->parser->print($base)),
        ];
    }
}
