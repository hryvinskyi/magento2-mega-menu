<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Product\Source;

use Hryvinskyi\MegaMenuApi\Api\ProductSourceInterface;

/**
 * The ways a products block may choose its products, by code
 *
 * Filled through the container configuration (argument `sources`); a module adds a source with an item of its own.
 */
class ProductSources
{
    /**
     * @var array<string, ProductSourceInterface>
     */
    private array $sources = [];

    /**
     * @param array<array-key,ProductSourceInterface> $sources each found by its own code
     */
    public function __construct(array $sources = [])
    {
        foreach ($sources as $source) {
            $this->sources[$source->getCode()] = $source;
        }
    }

    /**
     * Whether a source has this code
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return isset($this->sources[$code]);
    }

    /**
     * Get the source with this code
     *
     * @param string $code
     * @return ProductSourceInterface
     * @throws \InvalidArgumentException When no source has the code
     */
    public function get(string $code): ProductSourceInterface
    {
        return $this->sources[$code]
            ?? throw new \InvalidArgumentException(sprintf('No product source is registered as "%s".', $code));
    }

    /**
     * Get the source with this code, or the first there is
     *
     * @param string $code
     * @return ProductSourceInterface|null Null in a shop without a source
     */
    public function preferred(string $code): ?ProductSourceInterface
    {
        return $this->sources[$code] ?? $this->all()[0] ?? null;
    }

    /**
     * Every source, in the order they were registered
     *
     * @return list<ProductSourceInterface>
     */
    public function all(): array
    {
        return array_values($this->sources);
    }
}
