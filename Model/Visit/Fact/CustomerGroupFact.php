<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit\Fact;

use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\VisitFactInterface;

/**
 * The visitor's customer group, by its id; every visit gives it, a guest's being the group of guests
 */
class CustomerGroupFact implements VisitFactInterface
{
    public const CODE = 'customer_group';

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return (string)__('Customer group');
    }

    /**
     * @inheritDoc
     */
    public function isAboutPage(): bool
    {
        return false;
    }

    /**
     * @inheritDoc
     */
    public function getOperators(): array
    {
        return ['==', '!=', '()', '!()'];
    }

    /**
     * @inheritDoc
     */
    public function valuesFor(VisitInterface $visit): ?array
    {
        return [(string)$visit->getCustomerGroupId()];
    }
}
