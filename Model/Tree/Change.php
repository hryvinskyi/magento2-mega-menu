<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * One change of a campaign, immutable
 */
class Change implements ChangeInterface
{
    /**
     * @param string $operation
     * @param string $partId
     * @param ValuesInterface $values the operation's arguments
     */
    public function __construct(
        private readonly string $operation,
        private readonly string $partId,
        private readonly ValuesInterface $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getOperation(): string
    {
        return $this->operation;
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
    public function getValues(): ValuesInterface
    {
        return $this->values;
    }
}
