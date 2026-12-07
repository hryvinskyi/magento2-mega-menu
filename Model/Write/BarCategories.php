<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The categories that have an item of their own in the bar: what a part at the top level links to (its `link`)
 *
 * A category group of "categories added later" leaves these out.
 */
class BarCategories
{
    private const LINK = 'link';
    private const KIND = 'k';

    /**
     * @param ReferenceResolversInterface $links
     */
    public function __construct(private readonly ReferenceResolversInterface $links)
    {
    }

    /**
     * The categories the parts of the top level link to
     *
     * @param list<PartInterface> $parts
     * @param WriteContextInterface $context
     * @return list<int>
     */
    public function of(array $parts, WriteContextInterface $context): array
    {
        $categoryIds = [];
        foreach ($parts as $part) {
            $values = $part->getValues();
            if (!$values->has(self::LINK)) {
                continue;
            }
            $reference = $values->child(self::LINK);
            $categoryId = $this->links->resolverOf($reference->text(self::KIND))->resolve($reference, $context)
                ->getCategoryId();
            if ($categoryId !== null) {
                $categoryIds[] = $categoryId;
            }
        }

        return $categoryIds;
    }
}
