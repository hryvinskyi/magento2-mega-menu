<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ListedNumber;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LinkedThingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\LinkedThingsInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\TreeLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * Names what a menu's tree links to the way the storefront would: each reference of the tree, wherever it stands,
 * is answered by its own kind in the store view, as it is when the menu is written
 *
 * A reference is told apart from another by the members its kind reads, so two parts linking to one category are
 * one thing. A reference the store view gives no name — a category it does not have, an address typed by hand —
 * names nothing a screen could call a part by, and is left out.
 */
class LinkedThings implements LinkedThingsInterface, TreeLinksInterface
{
    /**
     * @param DraftStoreInterface $drafts
     * @param StoreViewScopeInterface $storeViews
     * @param WriteContextFactoryInterface $contexts
     * @param WriteSession $session
     * @param ReferenceWalk $walk
     * @param ValuesReader $reader
     * @param ReferenceResolversInterface $resolvers
     * @param ListedNumber $listed
     * @param LinkedThingFactoryInterface $things
     */
    public function __construct(
        private readonly DraftStoreInterface $drafts,
        private readonly StoreViewScopeInterface $storeViews,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly WriteSession $session,
        private readonly ReferenceWalk $walk,
        private readonly ValuesReader $reader,
        private readonly ReferenceResolversInterface $resolvers,
        private readonly ListedNumber $listed,
        private readonly LinkedThingFactoryInterface $things
    ) {
    }

    /**
     * @inheritDoc
     */
    public function inDraft(int $menuId, int $storeId): array
    {
        $tree = $this->drafts->draftOf($menuId)?->getTree()
            ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));

        return $this->inTree($tree, $storeId);
    }

    /**
     * @inheritDoc
     */
    public function inTree(TreeInterface $tree, int $storeId): array
    {
        return $this->inTrees([$tree], $storeId);
    }

    /**
     * @inheritDoc
     */
    public function inTrees(array $trees, int $storeId): array
    {
        $context = $this->contexts->context(
            $storeId,
            $this->storeViews->codeOf($storeId),
            $this->storeViews->websiteOf($storeId),
            null
        );
        $this->session->start([]);
        $references = [];
        foreach ($trees as $tree) {
            $references += $this->referencesIn($tree->getParts());
        }
        $things = [];
        foreach ($references as $reference) {
            $thing = $this->thingOf($reference, $context);
            if ($thing !== null) {
                $things[] = $thing;
            }
        }

        return $things;
    }

    /**
     * Every reference the parts and the parts inside them hold, each once, in the order they first stand
     *
     * @param list<PartInterface> $parts
     * @return array<string, array<string, string|int>> Keyed by what tells one reference from another
     */
    private function referencesIn(array $parts): array
    {
        $found = [];
        foreach ($parts as $part) {
            $this->walk->map(
                $part->getValues()->toArray(),
                '',
                function (array $reference) use (&$found): array {
                    $portable = $this->walk->portable($reference);
                    $identity = $portable;
                    ksort($identity);
                    $found[json_encode($identity, JSON_THROW_ON_ERROR)] ??= $portable;

                    return $reference;
                }
            );
            $found += $this->referencesIn($part->getChildren());
        }

        return $found;
    }

    /**
     * What one reference names in the store view; null when it names nothing the store view calls by a name
     *
     * @param array<string, string|int> $reference
     * @param WriteContextInterface $context
     * @return LinkedThingInterface|null
     */
    private function thingOf(array $reference, WriteContextInterface $context): ?LinkedThingInterface
    {
        try {
            $values = $this->reader->read($reference, '');
        } catch (InvalidTreeException) {
            return null;
        }
        $resolved = $this->resolvers
            ->resolverOf((string)($reference[ReferenceFields::KIND] ?? ''))
            ->resolve($values, $context);
        if ($resolved->getName() === '') {
            return null;
        }
        $categoryId = $resolved->getCategoryId();

        return $this->things->create(
            $reference,
            $resolved->getName(),
            $resolved->getLink()?->getUrl(),
            $categoryId === null ? null : $this->listed->of($context->getStoreId(), $categoryId)
        );
    }
}
