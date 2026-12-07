<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Submenu;

use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\LinksWriterInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\SubmenuFactoryInterface;

/**
 * A dropdown: the entries the item's children yield, items and every other kind that stands among links
 */
class DropdownWriter implements SubmenuWriterInterface
{
    private const CODE = 'drop';

    /**
     * @param SubmenuFactoryInterface $written
     */
    public function __construct(private readonly SubmenuFactoryInterface $written)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function write(
        PartInterface $item,
        WriteContextInterface $context,
        LinksWriterInterface $links
    ): ?WrittenSubmenuInterface {
        $entries = $links->entries($item->getChildren(), $context);

        return $entries === [] ? null : $this->written->dropdown($entries);
    }
}
