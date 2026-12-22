<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Preview;

use Hryvinskyi\MegaMenu\Model\Write\MenuBuilder;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The whole menu of a kept draft, written for a store view
 *
 * The same write the saved draft goes through, over the tree and the Design read again from the kept draft; the
 * result is handed back rather than stored.
 */
class KeptDraftMenu implements KeptDraftMenuInterface
{
    /**
     * @param KeptDraftsInterface $drafts
     * @param MenuRepositoryInterface $menus
     * @param MenuBuilder $builder
     */
    public function __construct(
        private readonly KeptDraftsInterface $drafts,
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuBuilder $builder
    ) {
    }

    /**
     * @inheritDoc
     */
    public function menuOf(string $token, int $menuId, int $storeId): ?WrittenMenuInterface
    {
        return $this->written($token, $menuId, $storeId, false);
    }

    /**
     * @inheritDoc
     */
    public function editedMenuOf(string $token, int $menuId, int $storeId): ?WrittenMenuInterface
    {
        return $this->written($token, $menuId, $storeId, true);
    }

    /**
     * The menu of the kept draft, with or without the parts that show nothing
     *
     * @param string $token
     * @param int $menuId
     * @param int $storeId
     * @param bool $emptyParts
     * @return WrittenMenuInterface|null
     * @throws NoSuchEntityException
     * @throws \JsonException
     */
    private function written(string $token, int $menuId, int $storeId, bool $emptyParts): ?WrittenMenuInterface
    {
        $draft = $this->drafts->contentOf($token, $menuId);
        if ($draft === null) {
            return null;
        }

        return $this->builder->build(
            $this->menus->get($menuId),
            $draft->getTree(),
            $draft->getDesign(),
            $storeId,
            $emptyParts
        );
    }
}
