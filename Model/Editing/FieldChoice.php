<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;

/**
 * One of the values a field offers
 */
class FieldChoice implements FieldChoiceInterface
{
    /**
     * @param string $value
     * @param string $label
     */
    public function __construct(
        private readonly string $value,
        private readonly string $label
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }
}
