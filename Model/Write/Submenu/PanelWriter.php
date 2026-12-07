<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\Submenu;

use Hryvinskyi\MegaMenu\Model\Write\AmongLinks\LinksWriterInterface;
use Hryvinskyi\MegaMenu\Model\Write\ColumnWriter;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\SubmenuFactoryInterface;

/**
 * A panel: the item's columns, as wide as the page when the item's `w` is `full`
 */
class PanelWriter implements SubmenuWriterInterface
{
    private const CODE = 'mega';
    private const WIDTH = 'w';
    private const FULL = 'full';

    /**
     * @param ColumnWriter $columns
     * @param SubmenuFactoryInterface $written
     */
    public function __construct(
        private readonly ColumnWriter $columns,
        private readonly SubmenuFactoryInterface $written
    ) {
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
        $columns = $this->columns->write($item->getChildren(), $context);

        return $columns === []
            ? null
            : $this->written->panel($columns, $item->getValues()->text(self::WIDTH) === self::FULL);
    }
}
