<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * One value of a filterable attribute that products listed in a category have, immutable
 */
class AttributeValueFact implements AttributeValueFactInterface
{
    /**
     * @param int $optionId
     * @param string $label
     * @param int $count
     * @param string $swatch
     */
    public function __construct(
        private readonly int $optionId,
        private readonly string $label,
        private readonly int $count,
        private readonly string $swatch
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getOptionId(): int
    {
        return $this->optionId;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getCount(): int
    {
        return $this->count;
    }

    /**
     * @inheritDoc
     */
    public function getSwatch(): string
    {
        return $this->swatch;
    }
}
