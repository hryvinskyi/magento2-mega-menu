<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldConditionInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;

/**
 * When a screen shows a field
 */
class FieldCondition implements FieldConditionInterface
{
    /**
     * @var list<Place>
     */
    private readonly array $places;

    /**
     * @param array<array-key,Place> $places
     * @param array<string,list<string>> $values
     */
    public function __construct(
        array $places = [],
        private readonly array $values = []
    ) {
        $this->places = array_values($places);
    }

    /**
     * @inheritDoc
     */
    public function getPlaces(): array
    {
        return $this->places;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): array
    {
        return $this->values;
    }
}
