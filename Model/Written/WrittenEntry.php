<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;

/**
 * A link of the bar, of a dropdown or of a block, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy: the screens it
 * is hidden on are named by a person, and a generated factory would read a nested `instance` or `argument` key of
 * an array argument as wiring.
 */
class WrittenEntry implements WrittenEntryInterface
{
    /**
     * @var string
     */
    private string $key = '';

    /**
     * @var string
     */
    private string $partId = '';

    /**
     * @var string
     */
    private string $title = '';

    /**
     * @var WrittenLinkInterface|null
     */
    private ?WrittenLinkInterface $link = null;

    /**
     * @var WrittenSubmenuInterface|null
     */
    private ?WrittenSubmenuInterface $submenu = null;

    /**
     * @var string
     */
    private string $badge = '';

    /**
     * @var bool
     */
    private bool $highlighted = false;

    /**
     * @var int|null
     */
    private ?int $count = null;

    /**
     * @var WrittenPictureInterface|null
     */
    private ?WrittenPictureInterface $picture = null;

    /**
     * @var string
     */
    private string $swatch = '';

    /**
     * @var array<string, list<string>>
     */
    private array $hidden = [];

    /**
     * @var WrittenDesignInterface|null
     */
    private ?WrittenDesignInterface $design = null;

    /**
     * A copy holding these values
     *
     * @param string $key
     * @param string $partId
     * @param string $title
     * @param WrittenLinkInterface|null $link
     * @param WrittenSubmenuInterface|null $submenu
     * @param string $badge
     * @param bool $highlighted
     * @param int|null $count
     * @param WrittenPictureInterface|null $picture
     * @param string $swatch
     * @param array<string,list<string>> $hidden breakpoint set → breakpoints it is not shown on
     * @param WrittenDesignInterface|null $design
     * @return self
     */
    public function withData(
        string $key,
        string $partId,
        string $title,
        ?WrittenLinkInterface $link,
        ?WrittenSubmenuInterface $submenu,
        string $badge,
        bool $highlighted,
        ?int $count,
        ?WrittenPictureInterface $picture,
        string $swatch,
        array $hidden,
        ?WrittenDesignInterface $design
    ): self {
        $copy = clone $this;
        $copy->key = $key;
        $copy->partId = $partId;
        $copy->title = $title;
        $copy->link = $link;
        $copy->submenu = $submenu;
        $copy->badge = $badge;
        $copy->highlighted = $highlighted;
        $copy->count = $count;
        $copy->picture = $picture;
        $copy->swatch = $swatch;
        $copy->hidden = $hidden;
        $copy->design = $design;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return $this->key;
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
    public function getTitle(): string
    {
        return $this->title;
    }

    /**
     * @inheritDoc
     */
    public function getLink(): ?WrittenLinkInterface
    {
        return $this->link;
    }

    /**
     * @inheritDoc
     */
    public function getBadge(): string
    {
        return $this->badge;
    }

    /**
     * @inheritDoc
     */
    public function isHighlighted(): bool
    {
        return $this->highlighted;
    }

    /**
     * @inheritDoc
     */
    public function getCount(): ?int
    {
        return $this->count;
    }

    /**
     * @inheritDoc
     */
    public function getPicture(): ?WrittenPictureInterface
    {
        return $this->picture;
    }

    /**
     * @inheritDoc
     */
    public function getSwatch(): string
    {
        return $this->swatch;
    }

    /**
     * @inheritDoc
     */
    public function getHidden(): array
    {
        return $this->hidden;
    }

    /**
     * @inheritDoc
     */
    public function getSubmenu(): ?WrittenSubmenuInterface
    {
        return $this->submenu;
    }

    /**
     * @inheritDoc
     */
    public function getDesign(): ?WrittenDesignInterface
    {
        return $this->design;
    }
}
