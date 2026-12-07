<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;

/**
 * The request for a new menu as it was given, immutable
 *
 * A new instance asks for nothing. The request arrives through withRequest(), which answers a copy: the name was
 * typed by a person, and the container's object factory would read an array argument as wiring.
 */
class NewMenu implements NewMenuInterface
{
    /**
     * @var string
     */
    private string $name = '';

    /**
     * @var string
     */
    private string $place = '';

    /**
     * @var list<int>
     */
    private array $storeIds = [];

    /**
     * @var string
     */
    private string $seed = '';

    /**
     * @var int|null
     */
    private ?int $copyOf = null;

    /**
     * A copy holding the request
     *
     * @param string $name
     * @param string $place
     * @param list<int> $storeIds
     * @param string $seed
     * @param int|null $copyOf
     * @return self
     */
    public function withRequest(string $name, string $place, array $storeIds, string $seed, ?int $copyOf): self
    {
        $request = clone $this;
        $request->name = $name;
        $request->place = $place;
        $request->storeIds = $storeIds;
        $request->seed = $seed;
        $request->copyOf = $copyOf;

        return $request;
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
    public function getSeed(): string
    {
        return $this->seed;
    }

    /**
     * @inheritDoc
     */
    public function getCopyOf(): ?int
    {
        return $this->copyOf;
    }
}
