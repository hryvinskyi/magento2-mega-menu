<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\CategoryGroupPart;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Write\BarCategories;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The category group a part identifier names in a menu's draft, with the place it stands in and the facts of the
 * store view it is read for
 *
 * Reading one group is reading a menu for a store view: the write session is started with the categories the bar
 * links to, because a group of "the categories added later" is about those, and the catalogue is read once for
 * whatever asks next. The place a part stands in is the kinds' answer, not the document's: the kind of the part
 * above decides where its parts stand, exactly as the parser decides it when the draft is read.
 *
 * @phpstan-type FoundGroup array{part: PartInterface, place: Place, context: WriteContextInterface}
 */
class GroupInDraft
{
    /**
     * @param DraftStoreInterface $drafts
     * @param StoreViewScopeInterface $storeViews
     * @param WriteContextFactoryInterface $contexts
     * @param BarCategories $barCategories
     * @param WriteSession $session
     * @param PartKinds $kinds
     */
    public function __construct(
        private readonly DraftStoreInterface $drafts,
        private readonly StoreViewScopeInterface $storeViews,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly BarCategories $barCategories,
        private readonly WriteSession $session,
        private readonly PartKinds $kinds
    ) {
    }

    /**
     * The category group of a menu's draft, with its place and the facts of the store view
     *
     * @param int $menuId
     * @param string $partId
     * @param int $storeId
     * @return FoundGroup
     * @throws NoSuchEntityException When the menu has no draft, or its draft holds no category group of that
     *     identifier
     */
    public function of(int $menuId, string $partId, int $storeId): array
    {
        $tree = $this->drafts->draftOf($menuId)?->getTree()
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
        $context = $this->contexts->context(
            $storeId,
            $this->storeViews->codeOf($storeId),
            $this->storeViews->websiteOf($storeId),
            null
        );
        $parts = $tree->getParts();
        $this->session->start($this->barCategories->of($parts, $context));
        $found = $this->findIn($parts, Place::TopLevel, $partId);
        if ($found === null || $found['part']->getKind() !== CategoryGroupPart::CODE) {
            throw new NoSuchEntityException(
                __('The draft of menu %1 holds no category group identified by "%2".', $menuId, $partId)
            );
        }

        return ['part' => $found['part'], 'place' => $found['place'], 'context' => $context];
    }

    /**
     * The part a list of parts holds under an identifier, with the place it stands in
     *
     * @param list<PartInterface> $parts
     * @param Place $place where these parts stand
     * @param string $partId
     * @return array{part: PartInterface, place: Place}|null Null when none of them, and nothing inside them, has
     *     the identifier
     */
    private function findIn(array $parts, Place $place, string $partId): ?array
    {
        foreach ($parts as $part) {
            if ($part->getId() === $partId) {
                return ['part' => $part, 'place' => $place];
            }
            $inside = $this->kinds->of($part->getKind())?->placeOfChildren($part->getValues());
            $found = $inside === null ? null : $this->findIn($part->getChildren(), $inside, $partId);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }
}
