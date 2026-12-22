<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Editing\DesignFields;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\LinkedEntryWriter;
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
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;

/**
 * Links chosen by hand: a heading and the `link` parts it holds
 *
 * Each link is written by the rules of an item of the bar: a link to something that is not available, or to an
 * empty category, follows the shop's settings for such links, and its title is the one typed for it, else the name
 * of what it leads to. The heading is the title typed for the block and may be empty. A block left with no link is
 * left out.
 */
class LinksBlock implements BlockKindInterface
{
    /**
     * The code a block of links names itself with, as the `k` field of a part holds it
     */
    public const CODE = 'links';

    /**
     * The glyph a screen draws the block's rows with
     */
    private const ICON = 'list';

    /**
     * The fields a block of links takes: a heading, a display rule and the screens it is not shown on
     */
    public const FIELDS = ['t', 'cond', 'hide'];
    private const CHILD = 'link';

    /**
     * @param FieldChecker $fields
     * @param LinkedEntryWriter $entries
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
        private readonly LinkedEntryWriter $entries,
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
        $this->fields->titles($values, 't', $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        foreach ($part->getChildren() as $index => $child) {
            if ($child->getKind() !== self::CHILD) {
                throw new InvalidTreeException(
                    __('A block of links holds links only.'),
                    sprintf('%s.kids[%d]', $path, $index)
                );
            }
        }
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $links = (string)__('Links');

        return $this->kinds->block(
            self::CODE,
            $links,
            self::ICON,
            [
                $this->descriptions->titles('t', (string)__('Heading'), $links),
                ...$this->common->whenShown(),
            ],
            Place::Block,
            ['t' => ['*' => $links]],
            $this->design->ofBlock(true, true)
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
        $entries = [];
        foreach ($part->getChildren() as $link) {
            $entry = $this->entries->write($link, $context);
            if ($entry !== null) {
                $entries[] = $entry;
            }
        }
        if ($entries === []) {
            return null;
        }
        $values = $part->getValues();

        return $this->written->block(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            self::CODE,
            $this->titles->of($values->texts('t'), $context->getStoreCode(), ''),
            $entries,
            null,
            null,
            null,
            [],
            $this->screens->hidden($values, 'hide'),
            [],
            null
        );
    }
}
