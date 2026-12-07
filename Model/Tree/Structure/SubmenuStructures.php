<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenuApi\Api\Data\Editing\SubmenuDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Tree\SubmenuStructureInterface;

/**
 * The kinds of submenu an item may open, by the value of its `sub` field
 */
class SubmenuStructures
{
    /**
     * @var array<string, SubmenuStructureInterface>
     */
    private array $structures = [];

    /**
     * @param array<array-key,SubmenuStructureInterface> $structures each found by its own code
     */
    public function __construct(array $structures = [])
    {
        foreach ($structures as $structure) {
            $this->structures[$structure->getCode()] = $structure;
        }
    }

    /**
     * Get every value of `sub` an item may have
     *
     * @return list<string>
     */
    public function codes(): array
    {
        return array_map('strval', array_keys($this->structures));
    }

    /**
     * Get the member for a value of `sub`
     *
     * @param string $code
     * @return SubmenuStructureInterface
     * @throws \InvalidArgumentException When no member answers for the value
     */
    public function get(string $code): SubmenuStructureInterface
    {
        return $this->structures[$code]
            ?? throw new \InvalidArgumentException(sprintf('No submenu is registered as "%s".', $code));
    }

    /**
     * Get what every shape of submenu the shop has says about itself
     *
     * @return list<SubmenuDescriptionInterface> A shape that describes itself as nothing is left out
     */
    public function describeAll(): array
    {
        $described = [];
        foreach ($this->structures as $structure) {
            $description = $structure->describe();
            if ($description !== null) {
                $described[] = $description;
            }
        }

        return $described;
    }
}
