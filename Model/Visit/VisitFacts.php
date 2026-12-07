<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenuApi\Api\VisitFactInterface;

/**
 * The facts a display rule may ask about a visit, by code
 *
 * Filled through the container configuration (argument `facts`); a module adds a fact with an item of its own.
 */
class VisitFacts
{
    /**
     * @var array<string, VisitFactInterface>
     */
    private array $facts = [];

    /**
     * @param array<array-key,VisitFactInterface> $facts each found by its own code
     */
    public function __construct(array $facts = [])
    {
        foreach ($facts as $fact) {
            $this->facts[$fact->getCode()] = $fact;
        }
    }

    /**
     * Whether a fact has this code
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return isset($this->facts[$code]);
    }

    /**
     * Get the fact with this code
     *
     * @param string $code
     * @return VisitFactInterface
     * @throws \InvalidArgumentException When no fact has the code
     */
    public function get(string $code): VisitFactInterface
    {
        return $this->facts[$code]
            ?? throw new \InvalidArgumentException(sprintf('No visit fact is registered as "%s".', $code));
    }

    /**
     * Get every fact
     *
     * @return list<VisitFactInterface>
     */
    public function all(): array
    {
        return array_values($this->facts);
    }
}
