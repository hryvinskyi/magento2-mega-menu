<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LeftOutReason;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\NewPartInterface;

/**
 * Creates what a screen that edits a menu is answered with; each method only creates one thing from its arguments
 *
 * A part's fields travel inside an array to the factory the container generates, which reads a member named
 * `instance` or `argument` as wiring of its own: a field of a part is never named either of those.
 */
interface EditingFactoryInterface
{
    /**
     * One subcategory a category group considers
     *
     * @param int $categoryId
     * @param string $title the title the menu prints for it
     * @param string $ownTitle the title typed for it in this group; empty when it has none
     * @param string $badge
     * @param LeftOutReason|null $leftOutBy null for a subcategory the menu prints
     * @return CategoryGroupEntryInterface
     */
    public function entry(
        int $categoryId,
        string $title,
        string $ownTitle,
        string $badge,
        ?LeftOutReason $leftOutBy = null
    ): CategoryGroupEntryInterface;

    /**
     * A part for a screen to put into a tree, which mints the identifiers it and its parts get
     *
     * @param string $kind
     * @param array<string,mixed> $values the part's own fields, in the stored form
     * @param list<NewPartInterface> $parts the parts standing inside it, in order
     * @return NewPartInterface
     */
    public function part(string $kind, array $values, array $parts = []): NewPartInterface;
}
