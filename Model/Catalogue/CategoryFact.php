<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * A category as one store view shows it, immutable
 */
class CategoryFact implements CategoryFactInterface
{
    /**
     * @param int $id
     * @param int $parentId
     * @param string $name
     * @param string $url
     * @param bool $active
     * @param bool $inMenu
     * @param string $image the picture's path in the media folder; '' when it has none
     */
    public function __construct(
        private readonly int $id,
        private readonly int $parentId,
        private readonly string $name,
        private readonly string $url,
        private readonly bool $active,
        private readonly bool $inMenu,
        private readonly string $image
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * @inheritDoc
     */
    public function getParentId(): int
    {
        return $this->parentId;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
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
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * @inheritDoc
     */
    public function isInMenu(): bool
    {
        return $this->inMenu;
    }

    /**
     * @inheritDoc
     */
    public function getImage(): string
    {
        return $this->image;
    }
}
