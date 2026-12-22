<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Written\WrittenBlock;
use Hryvinskyi\MegaMenu\Model\Written\WrittenColumn;
use Hryvinskyi\MegaMenu\Model\Written\WrittenDesign;
use Hryvinskyi\MegaMenu\Model\Written\WrittenEntry;
use Hryvinskyi\MegaMenu\Model\Written\WrittenHead;
use Hryvinskyi\MegaMenu\Model\Written\WrittenLink;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenu;
use Hryvinskyi\MegaMenu\Model\Written\WrittenMenuFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenPicture;
use Hryvinskyi\MegaMenu\Model\Written\WrittenSubmenu;
use Hryvinskyi\MegaMenu\Model\Written\WrittenTab;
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
 * Builds the module's own written values, as the generated factories do in the shop
 */
class WrittenFactoryFake implements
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
    public function link(string $url, bool $external = false, string $target = ''): WrittenLinkInterface
    {
        return new WrittenLink($url, $external, $target);
    }

    public function picture(
        string $url,
        string $url2x,
        int $width,
        int $height,
        string $alt
    ): WrittenPictureInterface {
        return (new WrittenPicture())->withData($url, $url2x, $width, $height, $alt);
    }

    public function entry(
        string $key,
        string $partId,
        string $title,
        ?WrittenLinkInterface $link = null,
        ?WrittenSubmenuInterface $submenu = null,
        string $badge = '',
        bool $highlighted = false,
        ?int $count = null,
        ?WrittenPictureInterface $picture = null,
        string $swatch = '',
        array $hidden = [],
        ?WrittenDesignInterface $design = null
    ): WrittenEntryInterface {
        return (new WrittenEntry())->withData(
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

    public function dropdown(array $entries): WrittenSubmenuInterface
    {
        return (new WrittenSubmenu())->withData(WrittenSubmenuInterface::DROPDOWN, false, $entries, [], []);
    }

    public function panel(array $columns, bool $fullWidth = false): WrittenSubmenuInterface
    {
        return (new WrittenSubmenu())->withData(WrittenSubmenuInterface::PANEL, $fullWidth, [], $columns, []);
    }

    public function tabs(array $tabs, bool $fullWidth = false): WrittenSubmenuInterface
    {
        return (new WrittenSubmenu())->withData(WrittenSubmenuInterface::TABS, $fullWidth, [], [], $tabs);
    }

    public function tab(
        string $key,
        string $partId,
        string $title,
        ?WrittenLinkInterface $link,
        ?int $count,
        array $columns
    ): WrittenTabInterface {
        return (new WrittenTab())->withData($key, $partId, $title, $link, $count, $columns);
    }

    public function column(
        string $key,
        string $partId,
        int $width,
        array $widths,
        array $hidden,
        array $blocks,
        ?WrittenDesignInterface $design = null
    ): WrittenColumnInterface {
        return (new WrittenColumn())->withData($key, $partId, $width, $widths, $hidden, $blocks, $design);
    }

    public function block(
        string $key,
        string $partId,
        string $kind,
        string $title = '',
        array $entries = [],
        ?WrittenEntryInterface $all = null,
        ?WrittenPictureInterface $picture = null,
        ?WrittenLinkInterface $link = null,
        array $values = [],
        array $hidden = [],
        array $cacheTags = [],
        ?WrittenDesignInterface $design = null
    ): WrittenBlockInterface {
        return (new WrittenBlock())->withData(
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

    public function design(
        array $values,
        string $icon,
        ?WrittenPictureInterface $picture,
        string $iconPlace,
        string $iconSet = ''
    ): WrittenDesignInterface {
        return (new WrittenDesign())->withData($values, $icon, $picture, $iconPlace, $iconSet);
    }

    public function submenu(
        string $kind,
        bool $fullWidth,
        array $entries,
        array $columns,
        array $tabs
    ): WrittenSubmenuInterface {
        return (new WrittenSubmenu())->withData($kind, $fullWidth, $entries, $columns, $tabs);
    }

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
        string $stylesHash = ''
    ): WrittenHeadInterface {
        return (new WrittenHead())->withData(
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

    public function menu(
        WrittenHeadInterface $head,
        string $name,
        MenuDesignInterface $design,
        array $entries
    ): WrittenMenuInterface {
        return (new WrittenMenu())->withData($head, $name, $design, $entries);
    }
}
