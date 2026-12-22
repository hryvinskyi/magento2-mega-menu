<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Hryvinskyi\MegaMenu\Model\Check\Address\ShopPathsInterface;

/**
 * Paths of the shop whose verdicts a test gives; a path it says nothing about answers
 */
class ShopPathsFake implements ShopPathsInterface
{
    /**
     * @param array<int, array<string, PathVerdict>> $verdicts store view → path → what the lookups tell
     */
    public function __construct(private readonly array $verdicts = [])
    {
    }

    public function verdicts(int $storeId, array $paths): array
    {
        $found = [];
        foreach ($paths as $path) {
            $found[$path] = $this->verdicts[$storeId][$path] ?? PathVerdict::Answers;
        }

        return $found;
    }

    public function addressOf(int $storeId, string $path): string
    {
        return 'https://shop.test/' . $storeId . $path;
    }
}
