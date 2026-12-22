<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\AmongLinks;

use Hryvinskyi\MegaMenu\Model\Write\CategoryGroupEntries;
use Hryvinskyi\MegaMenu\Model\Write\OwnDesignWriter;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * A category group standing among links: replaced by one entry for each category it holds
 *
 * Its heading, its "view all" link and its way of showing apply to the block form only; here they change nothing.
 * Its own design is carried by each entry it is replaced by.
 */
class CategoryGroupAmongLinks implements AmongLinksInterface
{
    private const CODE = 'cats';

    /**
     * @param CategoryGroupEntries $groups
     * @param OwnDesignWriter $designs
     */
    public function __construct(
        private readonly CategoryGroupEntries $groups,
        private readonly OwnDesignWriter $designs
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function entries(PartInterface $part, WriteContextInterface $context, LinksWriterInterface $links): array
    {
        return $this->groups->entries(
            $part->getValues(),
            $part->getId(),
            $context,
            $this->designs->of($part, $context)
        );
    }
}
