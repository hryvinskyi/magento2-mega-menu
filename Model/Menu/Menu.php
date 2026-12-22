<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;

/**
 * A menu as it is stored, immutable
 *
 * A new instance holds nothing. What was read arrives through withData(), which answers a copy: the store views
 * are a list read from storage, and the container's object factory would read an array argument as wiring.
 */
class Menu implements MenuInterface
{
    /**
     * @var int
     */
    private int $id = 0;

    /**
     * @var string
     */
    private string $code = '';

    /**
     * @var string
     */
    private string $name = '';

    /**
     * @var string
     */
    private string $place = self::PLACE_HEADER;

    /**
     * @var list<int>
     */
    private array $storeIds = [];

    /**
     * @var string
     */
    private string $updatedAt = '';

    /**
     * @var string
     */
    private string $updatedBy = '';

    /**
     * A copy holding what was read
     *
     * @param int $id
     * @param string $code
     * @param string $name
     * @param string $place
     * @param list<int> $storeIds
     * @param string $updatedAt
     * @param string $updatedBy
     * @return self
     */
    public function withData(
        int $id,
        string $code,
        string $name,
        string $place,
        array $storeIds,
        string $updatedAt,
        string $updatedBy
    ): self {
        $copy = clone $this;
        $copy->id = $id;
        $copy->code = $code;
        $copy->name = $name;
        $copy->place = $place;
        $copy->storeIds = $storeIds;
        $copy->updatedAt = $updatedAt;
        $copy->updatedBy = $updatedBy;

        return $copy;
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
    public function getCode(): string
    {
        return $this->code;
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
    public function getPlace(): string
    {
        return $this->place;
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedAt(): string
    {
        return $this->updatedAt;
    }

    /**
     * @inheritDoc
     */
    public function getUpdatedBy(): string
    {
        return $this->updatedBy;
    }
}
