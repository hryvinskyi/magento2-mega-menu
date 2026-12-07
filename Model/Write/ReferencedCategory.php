<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The category a block reads its content from, as its reference (`cat`, `root` or `tab`) resolves in one store view
 */
class ReferencedCategory
{
    private const KIND = 'k';

    /**
     * @param ReferenceResolversInterface $links
     */
    public function __construct(private readonly ReferenceResolversInterface $links)
    {
    }

    /**
     * The ID of the category a reference names
     *
     * @param ValuesInterface $reference
     * @param WriteContextInterface $context
     * @return int|null Null when the category is not available in the store view
     */
    public function of(ValuesInterface $reference, WriteContextInterface $context): ?int
    {
        $resolved = $this->links->resolverOf($reference->text(self::KIND))->resolve($reference, $context);

        return $resolved->isAvailable() ? $resolved->getCategoryId() : null;
    }
}
