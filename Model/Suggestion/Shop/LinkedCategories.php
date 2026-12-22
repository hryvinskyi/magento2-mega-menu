<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;

/** The categories a stretch of a menu leads to: by links of its own, and by lists that fill themselves */
class LinkedCategories
{
    /**
     * Get the categories linked by some parts and by everything inside them
     *
     * @param iterable<PartInterface> $parts
     * @param array<int,int> $parents Category ID → the one it stands under
     * @param int $root The category a list without one of its own is filled from
     * @return array<int,true> By category ID
     */
    public function of(iterable $parts, array $parents, int $root): array
    {
        $linked = [];
        foreach ($parts as $part) {
            $fields = $part->getValues();
            $link = $fields->child('link');
            if ($link->text('k') === 'cat') {
                $linked[$link->number('id')] = true;
            }
            if ($part->getKind() === 'cats' || $fields->text('sub') === 'tabs') {
                $source = $fields->child($part->getKind() === 'cats' ? 'root' : 'src')->number('id', $root);
                $linked += $this->below($parents, $source, $fields->number('depth') === 2 ? 2 : 1);
            }
            $linked += $this->of($part->getChildren(), $parents, $root);
        }

        return $linked;
    }

    /**
     * Get the categories a list shows, so many levels down
     *
     * @param array<int,int> $parents
     * @param int $category
     * @param int $levels
     * @return array<int,true>
     */
    private function below(array $parents, int $category, int $levels): array
    {
        $found = [];
        foreach (array_keys($parents, $category, true) as $child) {
            $found[$child] = true;
            if ($levels > 1) {
                $found += $this->below($parents, $child, $levels - 1);
            }
        }

        return $found;
    }
}
