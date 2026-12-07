<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;

/**
 * The choices made for a whole menu, immutable
 *
 * A new instance holds the choices of a menu nobody changed. Read choices arrive through withChoices(), which
 * answers a copy: the breakpoints of the bar are a map read from storage, and the container's object factory would
 * read an array argument as wiring.
 */
class MenuDesign implements MenuDesignInterface
{
    public const ALIGN = 'align';
    public const UPPERCASE = 'caps';
    public const BAR_FROM = 'from';
    public const TRIGGER = 'trigger';
    public const ANIMATION = 'anim';
    public const MOBILE = 'mobile';
    public const PICTURES = 'images';
    public const SUBMENUS = 'submenus';

    /**
     * @var string
     */
    private string $align = 'center';

    /**
     * @var bool
     */
    private bool $uppercase = true;

    /**
     * @var array<string, string> breakpoint set → breakpoint name
     */
    private array $barFrom = [];

    /**
     * @var string
     */
    private string $trigger = MenuDesignInterface::TRIGGER_HOVER;

    /**
     * @var string
     */
    private string $animation = 'fade';

    /**
     * @var string
     */
    private string $mobile = 'drill';

    /**
     * @var string
     */
    private string $pictures = '';

    /**
     * @var string
     */
    private string $submenus = '';

    /**
     * A copy holding these choices
     *
     * @param string $align
     * @param bool $uppercase
     * @param array<string,string> $barFrom breakpoint set → the breakpoint from which the menu is a bar
     * @param string $trigger
     * @param string $animation
     * @param string $mobile
     * @param string $pictures
     * @param string $submenus
     * @return self
     */
    public function withChoices(
        string $align,
        bool $uppercase,
        array $barFrom,
        string $trigger,
        string $animation,
        string $mobile,
        string $pictures,
        string $submenus
    ): self {
        $copy = clone $this;
        $copy->align = $align;
        $copy->uppercase = $uppercase;
        $copy->barFrom = $barFrom;
        $copy->trigger = $trigger;
        $copy->animation = $animation;
        $copy->mobile = $mobile;
        $copy->pictures = $pictures;
        $copy->submenus = $submenus;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getAlign(): string
    {
        return $this->align;
    }

    /**
     * @inheritDoc
     */
    public function isUppercase(): bool
    {
        return $this->uppercase;
    }

    /**
     * @inheritDoc
     */
    public function getBarFrom(string $breakpointSet): string
    {
        return $this->barFrom[$breakpointSet] ?? '';
    }

    /**
     * @inheritDoc
     */
    public function getTrigger(): string
    {
        return $this->trigger;
    }

    /**
     * @inheritDoc
     */
    public function getAnimation(): string
    {
        return $this->animation;
    }

    /**
     * @inheritDoc
     */
    public function getMobile(): string
    {
        return $this->mobile;
    }

    /**
     * @inheritDoc
     */
    public function getPictures(): string
    {
        return $this->pictures;
    }

    /**
     * @inheritDoc
     */
    public function getSubmenus(): string
    {
        return $this->submenus;
    }

    /**
     * @inheritDoc
     */
    public function toArray(): array
    {
        return [
            self::ALIGN => $this->align,
            self::UPPERCASE => $this->uppercase,
            self::BAR_FROM => $this->barFrom,
            self::TRIGGER => $this->trigger,
            self::ANIMATION => $this->animation,
            self::MOBILE => $this->mobile,
            self::PICTURES => $this->pictures,
            self::SUBMENUS => $this->submenus,
        ];
    }
}
