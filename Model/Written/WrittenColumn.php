<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;

/**
 * A column of a panel or of a tab, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy: its widths and
 * hidden screens are keyed by names a person typed, and a generated factory would read a nested `instance` or
 * `argument` key of an array argument as wiring.
 */
class WrittenColumn implements WrittenColumnInterface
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
     * @var int
     */
    private int $width = 12;

    /**
     * @var array<string, array<string, int>>
     */
    private array $widths = [];

    /**
     * @var array<string, list<string>>
     */
    private array $hidden = [];

    /**
     * @var list<WrittenBlockInterface>
     */
    private array $blocks = [];

    /**
     * @var WrittenDesignInterface|null
     */
    private ?WrittenDesignInterface $design = null;

    /**
     * A copy holding these values
     *
     * @param string $key
     * @param string $partId
     * @param int $width of twelve
     * @param array<string,array<string,int>> $widths breakpoint set → breakpoint → width
     * @param array<string,list<string>> $hidden breakpoint set → breakpoints it is not shown on
     * @param list<WrittenBlockInterface> $blocks
     * @param WrittenDesignInterface|null $design
     * @return self
     */
    public function withData(
        string $key,
        string $partId,
        int $width,
        array $widths,
        array $hidden,
        array $blocks,
        ?WrittenDesignInterface $design
    ): self {
        $copy = clone $this;
        $copy->key = $key;
        $copy->partId = $partId;
        $copy->width = $width;
        $copy->widths = $widths;
        $copy->hidden = $hidden;
        $copy->blocks = $blocks;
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
    public function getWidth(): int
    {
        return $this->width;
    }

    /**
     * @inheritDoc
     */
    public function getWidths(): array
    {
        return $this->widths;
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
    public function getBlocks(): array
    {
        return $this->blocks;
    }

    /**
     * @inheritDoc
     */
    public function getDesign(): ?WrittenDesignInterface
    {
        return $this->design;
    }
}
