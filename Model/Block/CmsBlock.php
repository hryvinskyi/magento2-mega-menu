<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenu\Model\Catalogue\CmsBlockReaderInterface;
use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\Screens;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Magento\Cms\Model\Block;

/**
 * A CMS block of the shop, named by its identifier (`ident`)
 *
 * Written only when the store view shows an enabled block with that identifier; otherwise left out. It carries the
 * identifier as its value `identifier` and the two cache tags the platform cleans when the block's content changes —
 * one by its row, one by its identifier — so whatever prints the block is rebuilt then. The content itself is
 * rendered when the menu is printed, not when it is written.
 */
class CmsBlock implements BlockKindInterface
{
    private const CODE = 'cms';

    /**
     * The glyph a screen draws the block's rows with
     */
    private const ICON = 'widgets';
    private const FIELDS = ['ident', 't', 'cond', 'hide'];
    private const IDENTIFIER = 'ident';
    private const IDENTIFIER_LENGTH = 255;
    private const IDENTIFIER_PATTERN = '/^[A-Za-z0-9_-]+$/D';

    /**
     * @param FieldChecker $fields
     * @param CmsBlockReaderInterface $blocks
     * @param ShownTitle $titles
     * @param Screens $screens
     * @param Keys $keys
     * @param BlockFactoryInterface $written
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     * @param CommonFields $common
     * @param DesignFields $design
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly CmsBlockReaderInterface $blocks,
        private readonly ShownTitle $titles,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly BlockFactoryInterface $written,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CommonFields $common,
        private readonly DesignFields $design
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
    public function check(PartInterface $part, string $path): void
    {
        $values = $part->getValues();
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->required($values, self::IDENTIFIER, $path);
        $this->fields->text($values, self::IDENTIFIER, self::IDENTIFIER_LENGTH, $path);
        if (!preg_match(self::IDENTIFIER_PATTERN, $values->text(self::IDENTIFIER))) {
            throw new InvalidTreeException(
                __('A CMS block is named by its identifier: letters, digits, "-" and "_".'),
                $path . '.' . self::IDENTIFIER
            );
        }
        $this->fields->titles($values, 't', $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        if ($part->getChildren() !== []) {
            throw new InvalidTreeException(__('A CMS block holds no parts.'), $path . '.kids');
        }
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $block = (string)__('CMS block');

        return $this->kinds->block(
            self::CODE,
            $block,
            self::ICON,
            [
                $this->descriptions->text(
                    self::IDENTIFIER,
                    (string)__('Identifier of the block'),
                    $block,
                    self::IDENTIFIER_LENGTH,
                    true,
                    help: (string)__('Edited in Content › Blocks, with Page Builder if you use it.')
                ),
                $this->descriptions->titles('t', (string)__('Heading'), $block),
                ...$this->common->whenShown(),
            ],
            null,
            [],
            $this->design->ofBlock(false, false)
        );
    }

    /**
     * @inheritDoc
     */
    public function getOptionalReferences(): array
    {
        return [];
    }

    /**
     * @inheritDoc
     */
    public function write(PartInterface $part, WriteContextInterface $context): ?WrittenBlockInterface
    {
        $values = $part->getValues();
        $identifier = $values->text(self::IDENTIFIER);
        $rowId = $this->blocks->idOf($context->getStoreId(), $identifier);
        if ($rowId === null) {
            return null;
        }

        return $this->written->block(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            self::CODE,
            $this->titles->of($values->texts('t'), $context->getStoreCode(), ''),
            [],
            null,
            null,
            null,
            ['identifier' => $identifier],
            $this->screens->hidden($values, 'hide'),
            [Block::CACHE_TAG . '_' . $rowId, Block::CACHE_TAG . '_' . $identifier],
            null
        );
    }
}
