<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * A CMS page of one store view, switched on or not, immutable
 */
class PageFact implements PageFactInterface
{
    /**
     * @param string $identifier
     * @param string $title
     * @param string $url
     * @param bool $active
     */
    public function __construct(
        private readonly string $identifier,
        private readonly string $title,
        private readonly string $url,
        private readonly bool $active
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    /**
     * @inheritDoc
     */
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @inheritDoc
     */
    public function getUrl(): string
    {
        return $this->url;
    }
}
