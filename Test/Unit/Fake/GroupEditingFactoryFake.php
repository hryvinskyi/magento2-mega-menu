<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Editing\CategoryGroupEntry;
use Hryvinskyi\MegaMenu\Model\Editing\EditingFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Editing\NewPart;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\CategoryGroupEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\LeftOutReason;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\NewPartInterface;

/**
 * Builds what a screen that edits a menu reads, as the generated factories do in the shop
 */
class GroupEditingFactoryFake implements EditingFactoryInterface
{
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
        return new CategoryGroupEntry($categoryId, $title, $ownTitle, $badge, $leftOutBy);
    }

    /**
     * @inheritDoc
     */
    public function part(string $kind, array $values, array $parts = []): NewPartInterface
    {
        return new NewPart($kind, $values, $parts);
    }
}
