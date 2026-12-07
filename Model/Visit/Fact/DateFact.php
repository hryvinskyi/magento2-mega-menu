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
 * The day of the visit in the store's calendar, `YYYY-MM-DD`, which orders the same way as the days themselves
 */
class DateFact implements VisitFactInterface
{
    public const CODE = 'date';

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
        return (string)__('Date');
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
        return ['==', '>=', '<=', '>', '<'];
    }

    /**
     * @inheritDoc
     */
    public function valuesFor(VisitInterface $visit): ?array
    {
        return [$visit->getDate()];
    }
}
