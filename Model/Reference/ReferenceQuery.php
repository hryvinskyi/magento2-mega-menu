<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceQueryInterface;

/**
 * What a kind of reference is asked to look for, immutable
 */
class ReferenceQuery implements ReferenceQueryInterface
{
    /**
     * @param string $words
     * @param int $storeId
     * @param int $limit
     */
    public function __construct(
        private readonly string $words,
        private readonly int $storeId,
        private readonly int $limit
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getWords(): string
    {
        return $this->words;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
    }

    /**
     * @inheritDoc
     */
    public function getLimit(): int
    {
        return $this->limit;
    }
}
