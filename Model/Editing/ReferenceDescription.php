<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;

/**
 * What one kind of reference says about itself
 */
class ReferenceDescription implements ReferenceDescriptionInterface
{
    /**
     * @var list<FieldDescriptionInterface>
     */
    private readonly array $fields;

    /**
     * @param string $code
     * @param string $label
     * @param array<array-key,FieldDescriptionInterface> $fields
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        array $fields = []
    ) {
        $this->fields = array_values($fields);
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
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getFields(): array
    {
        return $this->fields;
    }
}
