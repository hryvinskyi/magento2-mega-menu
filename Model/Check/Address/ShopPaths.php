<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;

/**
 * Asks the lookups one after another, each only about the paths no earlier one knew, and calls a path none of them
 * knows missing; the home page always answers
 *
 * The lookups are the `lookups` argument in di.xml: the quickest first, those that leave a path to a visit last.
 */
class ShopPaths implements ShopPathsInterface
{
    /**
     * @param StoreAddressInterface $stores
     * @param array<array-key,PathLookupInterface> $lookups
     */
    public function __construct(
        private readonly StoreAddressInterface $stores,
        private readonly array $lookups = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function verdicts(int $storeId, array $paths): array
    {
        $asked = [];
        $verdicts = [];
        foreach ($paths as $typed) {
            $path = trim(substr($typed, 0, strcspn($typed, '?#')), '/');
            if ($path === '') {
                $verdicts[$typed] = PathVerdict::Answers;
            } else {
                $asked[$typed] = $path;
            }
        }
        foreach ($this->lookups as $lookup) {
            if ($asked === []) {
                break;
            }
            $known = $lookup->among($storeId, array_values(array_unique($asked)));
            $settled = array_intersect($asked, $known);
            $verdicts += array_fill_keys(array_keys($settled), $lookup->getVerdict());
            $asked = array_diff_key($asked, $settled);
        }

        return $verdicts + array_fill_keys(array_keys($asked), PathVerdict::Missing);
    }

    /**
     * @inheritDoc
     */
    public function addressOf(int $storeId, string $path): string
    {
        return $this->stores->baseUrl($storeId) . ltrim($path, '/');
    }
}
