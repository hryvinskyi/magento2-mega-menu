<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;

/**
 * One thing a check says about a menu's draft, immutable
 *
 * A new instance holds nothing. Its values arrive through withFinding(), which answers a copy, so a part or a store
 * view left out never travels to the generated factory as a null constructor argument.
 */
class Finding implements FindingInterface
{
    /**
     * @var string
     */
    private string $code = '';

    /**
     * @var FindingTone
     */
    private FindingTone $tone = FindingTone::Ok;

    /**
     * @var string|null
     */
    private ?string $partId = null;

    /**
     * @var int|null
     */
    private ?int $storeId = null;

    /**
     * @var array<string, string|int|bool|null>
     */
    private array $facts = [];

    /**
     * A copy holding this finding
     *
     * @param string $code
     * @param FindingTone $tone
     * @param string|null $partId
     * @param int|null $storeId
     * @param array<string,string|int|bool|null> $facts
     * @return self
     */
    public function withFinding(
        string $code,
        FindingTone $tone,
        ?string $partId,
        ?int $storeId,
        array $facts
    ): self {
        $copy = clone $this;
        $copy->code = $code;
        $copy->tone = $tone;
        $copy->partId = $partId;
        $copy->storeId = $storeId;
        $copy->facts = $facts;

        return $copy;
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
    public function getTone(): FindingTone
    {
        return $this->tone;
    }

    /**
     * @inheritDoc
     */
    public function getPartId(): ?string
    {
        return $this->partId;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): ?int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getFacts(): array
    {
        return $this->facts;
    }
}
