<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Factory;

use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactory;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenLinkFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;

/**
 * Delegates to the generated factories of links and resolved references
 *
 * Every argument is a scalar or an object: an address typed by a person or read from the catalogue never reaches
 * the generated factory inside an array, where a nested `instance` or `argument` key would be read as wiring.
 */
class ResolvedLinkFactoryAdapter implements ResolvedLinkFactoryInterface
{
    /**
     * @param WrittenLinkFactory $links
     * @param ResolvedLinkFactory $resolved
     */
    public function __construct(
        private readonly WrittenLinkFactory $links,
        private readonly ResolvedLinkFactory $resolved
    ) {
    }

    /**
     * @inheritDoc
     */
    public function link(string $url, bool $external, string $target): WrittenLinkInterface
    {
        return $this->links->create(['url' => $url, 'external' => $external, 'target' => $target]);
    }

    /**
     * @inheritDoc
     */
    public function resolved(
        bool $available,
        ?WrittenLinkInterface $link,
        string $name,
        ?int $categoryId
    ): ResolvedLinkInterface {
        return $this->resolved->create([
            'available' => $available,
            'link' => $link,
            'name' => $name,
            'categoryId' => $categoryId,
        ]);
    }
}
