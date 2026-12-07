<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;

/**
 * Where an entry, a tab or a block of a written menu leads, immutable
 */
class WrittenLink implements WrittenLinkInterface
{
    /**
     * @param string $url
     * @param bool $external
     * @param string $target `c<id>` for a category, `p<identifier>` for a CMS page, '' for anything else
     */
    public function __construct(
        private readonly string $url,
        private readonly bool $external,
        private readonly string $target
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * @inheritDoc
     */
    public function isExternal(): bool
    {
        return $this->external;
    }

    /**
     * @inheritDoc
     */
    public function getTarget(): string
    {
        return $this->target;
    }
}
