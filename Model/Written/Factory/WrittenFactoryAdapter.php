<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written\Factory;

use Hryvinskyi\MegaMenu\Model\Written\WrittenBlockFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenColumnFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDesignFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenEntryFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenHeadFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenLinkFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPictureFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenSubmenuFactory;
use Hryvinskyi\MegaMenu\Model\Written\WrittenTabFactory;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\ColumnFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\DesignFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\EntryFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\LinkFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\PictureFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\SubmenuFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Written\TabFactoryInterface;

/**
 * Delegates to the generated factories of the written values
 *
 * Every value but the link is created empty and then filled: the screens an entry, a column or a block is hidden on,
 * a column's widths, a block's own values, a part's own design and a menu's display rules carry names a person
 * typed, and a generated factory reads a nested `instance` or `argument` key of an array argument as wiring. A value
 * created empty also never hands a generated factory a null, which compiled wiring would take as "not given".
 */
class WrittenFactoryAdapter implements
    LinkFactoryInterface,
    PictureFactoryInterface,
    EntryFactoryInterface,
    SubmenuFactoryInterface,
    TabFactoryInterface,
    ColumnFactoryInterface,
    BlockFactoryInterface,
    DesignFactoryInterface,
    WrittenMenuFactoryInterface
{
    /**
     * @param WrittenLinkFactory $links
     * @param WrittenPictureFactory $pictures
     * @param WrittenEntryFactory $entries
     * @param WrittenSubmenuFactory $submenus
     * @param WrittenTabFactory $tabs
     * @param WrittenColumnFactory $columns
     * @param WrittenBlockFactory $blocks
     * @param WrittenHeadFactory $heads
     * @param WrittenMenuFactory $menus
     * @param WrittenDesignFactory $designs
     */
    public function __construct(
        private readonly WrittenLinkFactory $links,
        private readonly WrittenPictureFactory $pictures,
        private readonly WrittenEntryFactory $entries,
        private readonly WrittenSubmenuFactory $submenus,
        private readonly WrittenTabFactory $tabs,
        private readonly WrittenColumnFactory $columns,
        private readonly WrittenBlockFactory $blocks,
        private readonly WrittenHeadFactory $heads,
        private readonly WrittenMenuFactory $menus,
        private readonly WrittenDesignFactory $designs
    ) {
    }

    /**
     * @inheritDoc
     */
    public function link(string $url, bool $external = false, string $target = ''): WrittenLinkInterface
    {
        return $this->links->create(['url' => $url, 'external' => $external, 'target' => $target]);
    }

    /**
     * @inheritDoc
     */
    public function picture(
        string $url,
        string $url2x,
        int $width,
        int $height,
        string $alt
    ): WrittenPictureInterface {
        return $this->pictures->create()->withData($url, $url2x, $width, $height, $alt);
    }

    /**
     * @inheritDoc
     */
    public function entry(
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
    ): WrittenEntryInterface {
        return $this->entries->create()->withData(
            $key,
            $partId,
            $title,
            $link,
            $submenu,
            $badge,
            $highlighted,
            $count,
            $picture,
            $swatch,
            $hidden,
            $design
        );
    }

    /**
     * @inheritDoc
     */
    public function dropdown(array $entries): WrittenSubmenuInterface
    {
        return $this->submenus->create()->withData(WrittenSubmenuInterface::DROPDOWN, false, $entries, [], []);
    }

    /**
     * @inheritDoc
     */
    public function panel(array $columns, bool $fullWidth = false): WrittenSubmenuInterface
    {
        return $this->submenus->create()->withData(WrittenSubmenuInterface::PANEL, $fullWidth, [], $columns, []);
    }

    /**
     * @inheritDoc
     */
    public function tabs(array $tabs, bool $fullWidth = false): WrittenSubmenuInterface
    {
        return $this->submenus->create()->withData(WrittenSubmenuInterface::TABS, $fullWidth, [], [], $tabs);
    }

    /**
     * @inheritDoc
     */
    public function tab(
        string $key,
        string $partId,
        string $title,
        ?WrittenLinkInterface $link,
        ?int $count,
        array $columns
    ): WrittenTabInterface {
        return $this->tabs->create()->withData($key, $partId, $title, $link, $count, $columns);
    }

    /**
     * @inheritDoc
     */
    public function column(
        string $key,
        string $partId,
        int $width,
        array $widths,
        array $hidden,
        array $blocks,
        ?WrittenDesignInterface $design
    ): WrittenColumnInterface {
        return $this->columns->create()->withData($key, $partId, $width, $widths, $hidden, $blocks, $design);
    }

    /**
     * @inheritDoc
     */
    public function block(
        string $key,
        string $partId,
        string $kind,
        string $title,
        array $entries,
        ?WrittenEntryInterface $all,
        ?WrittenPictureInterface $picture,
        ?WrittenLinkInterface $link,
        array $values,
        array $hidden,
        array $cacheTags,
        ?WrittenDesignInterface $design
    ): WrittenBlockInterface {
        return $this->blocks->create()->withData(
            $key,
            $partId,
            $kind,
            $title,
            $entries,
            $all,
            $picture,
            $link,
            $values,
            $hidden,
            $cacheTags,
            $design
        );
    }

    /**
     * @inheritDoc
     */
    public function design(
        array $values,
        string $icon,
        ?WrittenPictureInterface $picture,
        string $iconPlace,
        string $iconSet = ''
    ): WrittenDesignInterface {
        return $this->designs->create()->withData($values, $icon, $picture, $iconPlace, $iconSet);
    }

    /**
     * @inheritDoc
     */
    public function submenu(
        string $kind,
        bool $fullWidth,
        array $entries,
        array $columns,
        array $tabs
    ): WrittenSubmenuInterface {
        return $this->submenus->create()->withData($kind, $fullWidth, $entries, $columns, $tabs);
    }

    /**
     * @inheritDoc
     */
    public function head(
        int $menuId,
        int $storeId,
        string $code,
        string $revision,
        string $barHash,
        string $submenusHash,
        array $rules,
        bool $pageRules,
        bool $submenus,
        array $blockKinds,
        array $cacheTags,
        string $pictureLoading,
        string $submenuLoading,
        string $stylesHash
    ): WrittenHeadInterface {
        return $this->heads->create()->withData(
            $menuId,
            $storeId,
            $code,
            $revision,
            $barHash,
            $submenusHash,
            $rules,
            $pageRules,
            $submenus,
            $blockKinds,
            $cacheTags,
            $pictureLoading,
            $submenuLoading,
            $stylesHash
        );
    }

    /**
     * @inheritDoc
     */
    public function menu(
        WrittenHeadInterface $head,
        string $name,
        MenuDesignInterface $design,
        array $entries
    ): WrittenMenuInterface {
        return $this->menus->create()->withData($head, $name, $design, $entries);
    }
}
