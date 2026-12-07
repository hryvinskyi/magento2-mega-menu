<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VariantInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuForVisitInterface;

/**
 * Applies the display rules of a written menu to a visit: the variant hides every part whose rule fails
 */
class MenuForVisit implements MenuForVisitInterface
{
    /**
     * @param FailingRules $rules
     * @param MenuPreparation $preparation
     * @param VisitValuesFactoryInterface $values
     */
    public function __construct(
        private readonly FailingRules $rules,
        private readonly MenuPreparation $preparation,
        private readonly VisitValuesFactoryInterface $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function variantOf(WrittenHeadInterface $head, VisitInterface $visit): VariantInterface
    {
        return $this->values->variant($this->rules->partsOf($head, $visit));
    }

    /**
     * @inheritDoc
     */
    public function prepare(WrittenMenuInterface $menu, VariantInterface $variant): WrittenMenuInterface
    {
        return $this->preparation->prepare($menu, $variant);
    }
}
