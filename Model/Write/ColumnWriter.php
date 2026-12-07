<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\ColumnFactoryInterface;

/**
 * Writes the columns of a panel or of a tab
 *
 * Each block is written by its kind; a block its kind answers with null is left out, and a column left without a
 * block is left out.
 */
class ColumnWriter
{
    private const WIDTH = 'w';
    private const FULL_WIDTH = 12;

    /**
     * @param BlockKinds $blocks
     * @param Screens $screens
     * @param Keys $keys
     * @param ColumnFactoryInterface $written
     */
    public function __construct(
        private readonly BlockKinds $blocks,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly ColumnFactoryInterface $written
    ) {
    }

    /**
     * The columns that keep at least one block
     *
     * @param list<PartInterface> $columns
     * @param WriteContextInterface $context
     * @return list<WrittenColumnInterface>
     */
    public function write(array $columns, WriteContextInterface $context): array
    {
        $written = [];
        foreach ($columns as $column) {
            $blocks = [];
            foreach ($column->getChildren() as $block) {
                $writtenBlock = $this->blocks->get($block->getKind())->write($block, $context);
                if ($writtenBlock !== null) {
                    $blocks[] = $writtenBlock;
                }
            }
            if ($blocks === []) {
                continue;
            }
            $values = $column->getValues();
            $written[] = $this->written->column(
                $this->keys->of($column->getId(), $context),
                $column->getId(),
                $values->number(self::WIDTH, self::FULL_WIDTH),
                $this->screens->widths($values, 'bw'),
                $this->screens->hidden($values, 'hide'),
                $blocks
            );
        }

        return $written;
    }
}
