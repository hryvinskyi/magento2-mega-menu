<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Factory;

use Hryvinskyi\MegaMenu\Model\Tree\FieldChangeFactory;
use Hryvinskyi\MegaMenu\Model\Tree\FieldChangeFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\PartChangeFactory;
use Hryvinskyi\MegaMenu\Model\Tree\PartChangeFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeKind;

/**
 * Delegates to the generated factories of the changes between two trees
 *
 * A field's values are handed over after it is created, never as constructor arguments: they are stored data, which
 * the generated factory would read as wiring when it holds a nested `instance` or `argument` key.
 */
class ChangeListFactoryAdapter implements PartChangeFactoryInterface, FieldChangeFactoryInterface
{
    /**
     * @param PartChangeFactory $parts
     * @param FieldChangeFactory $fields
     */
    public function __construct(
        private readonly PartChangeFactory $parts,
        private readonly FieldChangeFactory $fields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function partChange(
        TreeChangeKind $kind,
        string $partId,
        string $holderId,
        int $position,
        array $fields
    ): TreeChangeInterface {
        return $this->parts->create([
            'kind' => $kind,
            'partId' => $partId,
            'holderId' => $holderId,
            'position' => $position,
            'fields' => $fields,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function fieldChange(string $field, mixed $before, mixed $after): FieldChangeInterface
    {
        return $this->fields->create()->withValues($field, $before, $after);
    }
}
