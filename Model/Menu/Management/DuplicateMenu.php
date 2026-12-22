<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Management;

use Hryvinskyi\MegaMenu\Model\Menu\CopiedTree;
use Hryvinskyi\MegaMenu\Model\Menu\FreeCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Copies a menu as a new draft: "‹name› (copy)", the next free identifier ending in `-copy`, the same place, no
 * store view, and the tree and Design live now (or those of the draft of a menu never published) without its
 * campaigns
 *
 * The identifier is free when it is proposed; another duplicate may take it before the copy is stored, and the
 * database then refuses it. The next free one is then looked for again, a bounded number of times. Serving no store
 * view, the copy changes nothing a storefront shows.
 */
class DuplicateMenu
{
    private const SUFFIX = 'copy';

    /**
     * How many identifiers a duplicate tries before the refusal leaves it
     */
    private const ATTEMPTS = 5;

    /**
     * @param MenuRepositoryInterface $menus
     * @param MenuCreationInterface $store
     * @param FreeCode $codes
     * @param CopiedTree $copies
     * @param MenuName $names
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuCreationInterface $store,
        private readonly FreeCode $codes,
        private readonly CopiedTree $copies,
        private readonly MenuName $names
    ) {
    }

    /**
     * Duplicate a menu
     *
     * @param int $menuId
     * @param string $actor
     * @return MenuInterface The copy
     * @throws NoSuchEntityException When the menu does not exist
     * @throws MenuRefusedException With the reason "identifier taken" when every identifier tried was taken before
     *     the copy could be stored
     */
    public function duplicate(int $menuId, string $actor): MenuInterface
    {
        $source = $this->menus->get($menuId);
        $name = $this->names->ofCopy($source->getName());
        $copied = $this->copies->content($menuId);
        for ($attempt = 1;; $attempt++) {
            $code = $this->codes->nextFree($source->getCode(), self::SUFFIX);
            try {
                $copyId = $this->store->insert(
                    $code,
                    $name,
                    $source->getPlace(),
                    [],
                    $copied->getDesign(),
                    $copied->getTree(),
                    $actor
                );

                return $this->menus->get($copyId);
            } catch (MenuRefusedException $refusal) {
                if ($refusal->getReason() !== MenuRefusal::IdentifierTaken || $attempt >= self::ATTEMPTS) {
                    throw $refusal;
                }
            }
        }
    }
}
