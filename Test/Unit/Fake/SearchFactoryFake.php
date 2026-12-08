<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceMatch;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceMatches;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceQuery;
use Hryvinskyi\MegaMenu\Model\Reference\SearchFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceQueryInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceMatchFactoryInterface;

/**
 * Builds the module's own searches and their answers, as the generated factories do in the shop
 */
class SearchFactoryFake implements SearchFactoryInterface, ReferenceMatchFactoryInterface
{
    public function query(string $words, int $storeId, int $limit): ReferenceQueryInterface
    {
        return new ReferenceQuery($words, $storeId, $limit);
    }

    public function matches(array $matches, bool $more): ReferenceMatchesInterface
    {
        return new ReferenceMatches($matches, $more);
    }

    public function found(
        string $kind,
        string $label,
        array $reference,
        string $name,
        string $path
    ): ReferenceMatchInterface {
        return new ReferenceMatch($kind, $label, $reference, $name, $path);
    }
}
