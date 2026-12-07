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
 * What a reference of the tree turned out to be in one store view, immutable
 */
class ResolvedLink implements ResolvedLinkInterface
{
    /**
     * A nullable parameter defaults to null: the compiled object factory takes a passed null as "not given" and
     * would otherwise ask the container for an instance of the parameter's interface
     *
     * @param bool $available
     * @param WrittenLinkInterface|null $link
     * @param string $name
     * @param int|null $categoryId
     */
    public function __construct(
        private readonly bool $available,
        private readonly ?WrittenLinkInterface $link = null,
        private readonly string $name = '',
        private readonly ?int $categoryId = null
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isAvailable(): bool
    {
        return $this->available;
    }

    /**
     * @inheritDoc
     */
    public function getLink(): ?WrittenLinkInterface
    {
        return $this->link;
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
    public function getCategoryId(): ?int
    {
        return $this->categoryId;
    }
}
