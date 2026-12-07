<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Change;

/**
 * The operations a campaign's change can name, by code
 */
class ChangeOperations
{
    /**
     * @var array<string, ChangeOperationInterface>
     */
    private array $operations = [];

    /**
     * @param array<array-key,ChangeOperationInterface> $operations each found by its own code
     */
    public function __construct(array $operations = [])
    {
        foreach ($operations as $operation) {
            $this->operations[$operation->getCode()] = $operation;
        }
    }

    /**
     * Whether an operation has this code
     *
     * @param string $code
     * @return bool
     */
    public function has(string $code): bool
    {
        return isset($this->operations[$code]);
    }

    /**
     * Get the operation with this code
     *
     * @param string $code
     * @return ChangeOperationInterface
     * @throws \InvalidArgumentException When no operation has the code
     */
    public function get(string $code): ChangeOperationInterface
    {
        return $this->operations[$code]
            ?? throw new \InvalidArgumentException(sprintf('No change operation is registered as "%s".', $code));
    }
}
