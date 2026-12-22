<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuCacheTagsInterface;

/**
 * What changed when a menu was written again, and so which cache tags are cleaned
 *
 * A written menu that came out as it was — the same bar, the same submenus, the same display rules, the same
 * stylesheet — cleans nothing. A change cleans the tag of the part that changed and nothing wider: the bar's tag
 * when the bar changed, the submenus' tag when a submenu changed. When what the stylesheet prints changed, its tag is
 * cleaned with the bar's: the page links the stylesheet beside the bar by an address that names its content, and a
 * browser keeps the content of an address for good.
 * A display rule changed on an item of the bar changes what the bar shows and hides the submenu with the item, so
 * it cleans both; one changed inside a submenu cleans the submenus. A menu written for a store view for the first
 * time cleans its stylesheet too, and every page of that store view: a page may have been cached without the menu
 * while it was missing. A removed written menu cleans its stylesheet with its bar and its submenus.
 *
 * Every page of the store view is cleaned as well whenever the menu starts or stops having a rule about the page
 * being viewed, and when its written menu is removed. What a page holds of the menu then changes outside the menu's
 * own tags: the address of the submenus a page prints carries the facts of that page only while some rule asks about
 * it, and a server that keeps the header as a fragment of its own holds the whole menu under the store view's tag
 * alone.
 */
class PurgedTags
{
    /**
     * @param MenuCacheTagsInterface $tags
     */
    public function __construct(private readonly MenuCacheTagsInterface $tags)
    {
    }

    /**
     * The tags to clean once a menu was written
     *
     * @param WrittenHeadInterface|null $before The head stored before; null when there was none
     * @param WrittenMenuInterface $after The menu written now
     * @return list<string> Empty when nothing changed
     */
    public function afterWrite(?WrittenHeadInterface $before, WrittenMenuInterface $after): array
    {
        $head = $after->getHead();
        $menuId = $head->getMenuId();
        if ($before === null) {
            return [
                $this->tags->ofMenu($menuId),
                $this->tags->ofSubmenus($menuId),
                $this->tags->ofStyles($menuId),
                $this->tags->ofHeader($head->getStoreId()),
            ];
        }
        $changedRules = $this->changedRules($before->getRules(), $head->getRules());
        $barRuleChanged = array_intersect($changedRules, $this->barPartIds($after)) !== [];
        $tags = [];
        $stylesChanged = $before->getStylesHash() !== $head->getStylesHash();
        if ($before->getBarHash() !== $head->getBarHash() || $barRuleChanged || $stylesChanged) {
            $tags[] = $this->tags->ofMenu($menuId);
        }
        if ($before->getSubmenusHash() !== $head->getSubmenusHash() || $changedRules !== []) {
            $tags[] = $this->tags->ofSubmenus($menuId);
        }
        if ($stylesChanged) {
            $tags[] = $this->tags->ofStyles($menuId);
        }
        if ($before->hasPageRules() !== $head->hasPageRules()) {
            $tags[] = $this->tags->ofHeader($head->getStoreId());
        }

        return $tags;
    }

    /**
     * The tags to clean once a written menu was removed
     *
     * @param int $menuId
     * @param int|null $storeId The store view whose written menu was removed; null when the menu itself is gone,
     *        whose pages were cleaned when the deletion was announced
     * @return list<string>
     */
    public function afterRemoval(int $menuId, ?int $storeId = null): array
    {
        $tags = [$this->tags->ofMenu($menuId), $this->tags->ofSubmenus($menuId), $this->tags->ofStyles($menuId)];
        if ($storeId !== null) {
            $tags[] = $this->tags->ofHeader($storeId);
        }

        return $tags;
    }

    /**
     * The parts whose display rule was given, changed or taken off
     *
     * @param array<string,string> $before
     * @param array<string,string> $after
     * @return list<string>
     */
    private function changedRules(array $before, array $after): array
    {
        $changed = [];
        foreach (array_keys($before + $after) as $partId) {
            if (($before[$partId] ?? null) !== ($after[$partId] ?? null)) {
                $changed[] = (string)$partId;
            }
        }

        return $changed;
    }

    /**
     * The parts the entries of the bar were written from
     *
     * @param WrittenMenuInterface $menu
     * @return list<string>
     */
    private function barPartIds(WrittenMenuInterface $menu): array
    {
        return array_map(
            static fn (WrittenEntryInterface $entry): string => $entry->getPartId(),
            $menu->getEntries()
        );
    }
}
