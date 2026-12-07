<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;

/**
 * Creates what the kinds of reference answer; each method creates one object from its arguments and computes nothing
 */
interface ResolvedLinkFactoryInterface
{
    /**
     * Where a reference leads
     *
     * @param string $url
     * @param bool $external whether it leads outside the shop
     * @param string $target `c<id>` for a category, `p<identifier>` for a CMS page, '' for anything else
     * @return WrittenLinkInterface
     */
    public function link(string $url, bool $external, string $target): WrittenLinkInterface;

    /**
     * What a reference turned out to be in one store view
     *
     * @param bool $available
     * @param WrittenLinkInterface|null $link null for "no link"
     * @param string $name the thing's own name in the store view
     * @param int|null $categoryId the category the reference names; null when it names none
     * @return ResolvedLinkInterface
     */
    public function resolved(
        bool $available,
        ?WrittenLinkInterface $link,
        string $name,
        ?int $categoryId
    ): ResolvedLinkInterface;
}
