<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\FieldChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeChangeKind;

/**
 * One change of a part between two trees, immutable
 */
class PartChange implements TreeChangeInterface
{
    /**
     * @param TreeChangeKind $kind
     * @param string $partId
     * @param string $holderId
     * @param int $position
     * @param list<FieldChangeInterface> $fields
     */
    public function __construct(
        private readonly TreeChangeKind $kind,
        private readonly string $partId,
        private readonly string $holderId,
        private readonly int $position,
        private readonly array $fields
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getKind(): TreeChangeKind
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getPartId(): string
    {
        return $this->partId;
    }

    /**
     * @inheritDoc
     */
    public function getHolderId(): string
    {
        return $this->holderId;
    }

    /**
     * @inheritDoc
     */
    public function getPosition(): int
    {
        return $this->position;
    }

    /**
     * @inheritDoc
     */
    public function getFieldChanges(): array
    {
        return $this->fields;
    }
}
