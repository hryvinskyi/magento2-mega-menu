<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\LinkToEmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;

/**
 * Writes the entry of a part that links somewhere — an item, or a link of a links block — or leaves it out
 *
 * In this order:
 * 1. The part's `link` is resolved by its kind. When what it leads to is not available (disabled, not in the store
 *    view, gone) and the shop leaves such links out, the part is left out with everything inside it. When the shop
 *    keeps showing them, the entry keeps the address the thing would have, or no address when the thing is gone.
 * 2. When it leads to a category that is available and empty, and the shop leaves links to such categories out,
 *    the part is left out with everything inside it. Nothing else — a CMS page, an address — is judged.
 * 3. Its title is the one typed for the store view, else the default one, else the name of what it leads to; a
 *    part that ends with no title is left out.
 * 4. Only then is what opens under it written, so nothing is written for a part that is left out.
 *
 * The entry carries the part's own design.
 */
class LinkedEntryWriter
{
    private const LINK = 'link';
    private const KIND = 'k';

    /**
     * @param ReferenceResolversInterface $links
     * @param LeftOutLinksInterface $config
     * @param LinkToEmptyCategory $empty
     * @param ShownTitle $titles
     * @param Screens $screens
     * @param Keys $keys
     * @param EntryFactoryInterface $written
     * @param OwnDesignWriter $designs
     */
    public function __construct(
        private readonly ReferenceResolversInterface $links,
        private readonly LeftOutLinksInterface $config,
        private readonly LinkToEmptyCategory $empty,
        private readonly ShownTitle $titles,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly EntryFactoryInterface $written,
        private readonly OwnDesignWriter $designs
    ) {
    }

    /**
     * The entry of a part that links somewhere
     *
     * @param PartInterface $part
     * @param WriteContextInterface $context
     * @param (callable():?WrittenSubmenuInterface)|null $submenu writes what opens under the part once it is kept
     * @return WrittenEntryInterface|null Null when the part is left out
     */
    public function write(
        PartInterface $part,
        WriteContextInterface $context,
        ?callable $submenu = null
    ): ?WrittenEntryInterface {
        $values = $part->getValues();
        $resolved = $this->resolve($part, $context);
        if ($resolved === null) {
            return null;
        }
        $title = $this->titles->of($values->texts('t'), $context->getStoreCode(), $resolved->getName());
        if ($title === '') {
            return null;
        }

        return $this->written->entry(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            $title,
            $resolved->getLink(),
            $submenu === null ? null : $submenu(),
            $values->text('badge'),
            $values->flag('hl'),
            null,
            null,
            '',
            $this->screens->hidden($values, 'hide'),
            $this->designs->of($part, $context)
        );
    }

    /**
     * What the part leads to, or null when the part is left out because of it
     *
     * @param PartInterface $part
     * @param WriteContextInterface $context
     * @return ResolvedLinkInterface|null
     */
    private function resolve(PartInterface $part, WriteContextInterface $context): ?ResolvedLinkInterface
    {
        $reference = $part->getValues()->child(self::LINK);
        $resolved = $this->links->resolverOf($reference->text(self::KIND))->resolve($reference, $context);
        if (!$resolved->isAvailable()) {
            return $this->config->leavesOutUnavailable() ? null : $resolved;
        }

        return $this->empty->isLeftOut($resolved, $context->getStoreId()) ? null : $resolved;
    }
}
