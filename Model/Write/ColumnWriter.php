<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenu\Model\Block\BlockKinds;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\ColumnFactoryInterface;

/**
 * Writes the columns of a panel or of a tab
 *
 * Each block is written by its kind; a block its kind answers with null is left out, and a column left without a
 * block is left out. For a person editing the menu both stay: the column is where the first block goes, and a block
 * with nothing to show stands under its heading, so that it can be found and filled. A column and each of its blocks carry their part's own design: a kind of block writes none of
 * its own, so a kind of any module gets it.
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
     * @param BlockFactoryInterface $writtenBlocks
     * @param OwnDesignWriter $designs
     * @param ShownTitle $titles
     */
    public function __construct(
        private readonly BlockKinds $blocks,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly ColumnFactoryInterface $written,
        private readonly BlockFactoryInterface $writtenBlocks,
        private readonly OwnDesignWriter $designs,
        private readonly ShownTitle $titles
    ) {
    }

    /**
     * The columns that keep at least one block; every column when the write keeps the parts that show nothing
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
                $writtenBlock = $this->blocks->get($block->getKind())->write($block, $context)
                    ?? ($context->keepsEmptyParts() ? $this->nothingOf($block, $context) : null);
                if ($writtenBlock !== null) {
                    $blocks[] = $this->withDesign($writtenBlock, $this->designs->of($block, $context));
                }
            }
            if ($blocks === [] && !$context->keepsEmptyParts()) {
                continue;
            }
            $values = $column->getValues();
            $written[] = $this->written->column(
                $this->keys->of($column->getId(), $context),
                $column->getId(),
                $values->number(self::WIDTH, self::FULL_WIDTH),
                $this->screens->widths($values, 'bw'),
                $this->screens->hidden($values, 'hide'),
                $blocks,
                $this->designs->of($column, $context)
            );
        }

        return $written;
    }

    /**
     * What stands in the place of a block with nothing to show: its heading alone
     *
     * @param PartInterface $block
     * @param WriteContextInterface $context
     * @return WrittenBlockInterface
     */
    private function nothingOf(PartInterface $block, WriteContextInterface $context): WrittenBlockInterface
    {
        $values = $block->getValues();

        return $this->writtenBlocks->block(
            $this->keys->of($block->getId(), $context),
            $block->getId(),
            WrittenBlockInterface::NOTHING,
            $this->titles->of($values->texts('t'), $context->getStoreCode(), ''),
            [],
            null,
            null,
            null,
            [],
            $this->screens->hidden($values, 'hide'),
            [],
            null
        );
    }

    /**
     * A written block carrying its part's own design
     *
     * @param WrittenBlockInterface $block
     * @param WrittenDesignInterface|null $design
     * @return WrittenBlockInterface
     */
    private function withDesign(WrittenBlockInterface $block, ?WrittenDesignInterface $design): WrittenBlockInterface
    {
        if ($design === null) {
            return $block;
        }

        return $this->writtenBlocks->block(
            $block->getKey(),
            $block->getPartId(),
            $block->getKind(),
            $block->getTitle(),
            $block->getEntries(),
            $block->getAll(),
            $block->getPicture(),
            $block->getLink(),
            $block->getValues(),
            $block->getHidden(),
            $block->getCacheTags(),
            $design
        );
    }
}
