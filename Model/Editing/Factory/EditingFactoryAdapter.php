<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing\Factory;

use Hryvinskyi\MegaMenu\Model\Editing\CategoryGroupEntryFactory;
use Hryvinskyi\MegaMenu\Model\Editing\EditingFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Editing\NewPartFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LeftOutReason;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\NewPartInterface;

/**
 * Delegates to the generated factories of what a screen that edits a menu is answered with
 */
class EditingFactoryAdapter implements EditingFactoryInterface
{
    /**
     * @param CategoryGroupEntryFactory $entries
     * @param NewPartFactory $parts
     */
    public function __construct(
        private readonly CategoryGroupEntryFactory $entries,
        private readonly NewPartFactory $parts
    ) {
    }

    /**
     * @inheritDoc
     */
    public function entry(
        int $categoryId,
        string $title,
        string $ownTitle,
        string $badge,
        ?LeftOutReason $leftOutBy = null
    ): CategoryGroupEntryInterface {
        return $this->entries->create([
            'categoryId' => $categoryId,
            'title' => $title,
            'ownTitle' => $ownTitle,
            'badge' => $badge,
            'leftOutBy' => $leftOutBy,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function part(string $kind, array $values, array $parts = []): NewPartInterface
    {
        return $this->parts->create(['kind' => $kind, 'values' => $values, 'parts' => $parts]);
    }
}
