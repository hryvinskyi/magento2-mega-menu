<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\PathLookupInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;

/**
 * A lookup that knows the paths a test gives it, in one store view, and remembers what it was asked
 */
class PathLookupFake implements PathLookupInterface
{
    /**
     * @var list<list<string>> The paths of each question
     */
    public array $asked = [];

    /**
     * @param PathVerdict $verdict
     * @param int $storeId
     * @param list<string> $known
     */
    public function __construct(
        private readonly PathVerdict $verdict,
        private readonly int $storeId,
        private readonly array $known
    ) {
    }

    public function getVerdict(): PathVerdict
    {
        return $this->verdict;
    }

    public function among(int $storeId, array $paths): array
    {
        $this->asked[] = $paths;

        return $storeId === $this->storeId ? array_values(array_intersect($paths, $this->known)) : [];
    }
}
