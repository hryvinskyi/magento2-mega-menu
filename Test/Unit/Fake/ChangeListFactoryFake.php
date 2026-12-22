<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Tree\FieldChange;
use Hryvinskyi\MegaMenu\Model\Tree\FieldChangeFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Tree\PartChange;
use Hryvinskyi\MegaMenu\Model\Tree\PartChangeFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeKind;

/**
 * Builds the module's own changes between two trees, as the generated factories do in the shop
 */
class ChangeListFactoryFake implements PartChangeFactoryInterface, FieldChangeFactoryInterface
{
    public function partChange(
        TreeChangeKind $kind,
        string $partId,
        string $holderId,
        int $position,
        array $fields
    ): TreeChangeInterface {
        return new PartChange($kind, $partId, $holderId, $position, $fields);
    }

    public function fieldChange(string $field, mixed $before, mixed $after): FieldChangeInterface
    {
        return (new FieldChange())->withValues($field, $before, $after);
    }
}
