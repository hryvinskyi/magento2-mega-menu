<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Head;

use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenParts;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * Writes the head of a written menu from what was written: its rules, its hashes, the kinds and cache tags of its
 * blocks, and the menu's own choices of loading
 */
class HeadWriter
{
    /**
     * @param PartRules $rules
     * @param WrittenParts $parts
     * @param MenuHashes $hashes
     * @param WrittenMenuFactoryInterface $menus
     */
    public function __construct(
        private readonly PartRules $rules,
        private readonly WrittenParts $parts,
        private readonly MenuHashes $hashes,
        private readonly WrittenMenuFactoryInterface $menus
    ) {
    }

    /**
     * The head of a menu written for a store view
     *
     * @param MenuInterface $menu
     * @param int $storeId
     * @param TreeInterface $tree the tree the menu was written from
     * @param list<WrittenEntryInterface> $bar
     * @return WrittenHeadInterface
     * @throws InvalidExpressionException When a rule the tree holds is not one about a visit
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function head(MenuInterface $menu, int $storeId, TreeInterface $tree, array $bar): WrittenHeadInterface
    {
        $rules = $this->rules->of($tree, $this->parts->partIds($bar));
        $kinds = [];
        $tags = [];
        foreach ($this->parts->blocks($bar) as $block) {
            $kinds[] = $block->getKind();
            $tags = [...$tags, ...$block->getCacheTags()];
        }
        $design = $menu->getDesign();
        $barHash = $this->hashes->bar($menu->getName(), $design, $bar);
        $submenusHash = $this->hashes->submenus($bar);

        return $this->menus->head(
            $menu->getId(),
            $storeId,
            $menu->getCode(),
            $this->hashes->revision($barHash, $submenusHash),
            $barHash,
            $submenusHash,
            $rules,
            $this->rules->asksAboutPage($rules),
            array_filter($bar, static fn (WrittenEntryInterface $entry): bool => $entry->getSubmenu() !== null) !== [],
            $this->sorted($kinds),
            $this->sorted($tags),
            $design->getPictures(),
            $design->getSubmenus()
        );
    }

    /**
     * Texts, each once, in alphabetical order
     *
     * @param list<string> $texts
     * @return list<string>
     */
    private function sorted(array $texts): array
    {
        $unique = array_values(array_unique($texts));
        sort($unique);

        return $unique;
    }
}
