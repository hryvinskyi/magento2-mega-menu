<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Transfer\ArrivedMenu;
use Hryvinskyi\MegaMenu\Model\Transfer\ImportedMenu;
use Hryvinskyi\MegaMenu\Model\Transfer\ImportPreview;
use Hryvinskyi\MegaMenu\Model\Transfer\MissingLink;
use Hryvinskyi\MegaMenu\Model\Transfer\TransferFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportPreviewInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;

/**
 * Creates the values of a transfer the way the container's factories do, without the container
 */
class TransferFactoryFake implements TransferFactoryInterface
{
    public function menu(
        string $name,
        string $code,
        array $versionNames,
        int $barItems,
        int $barItemsWithSubmenu,
        int $links,
        int $linksFound
    ): ImportedMenuInterface {
        return (new ImportedMenu())
            ->withData($name, $code, $versionNames, $barItems, $barItemsWithSubmenu, $links, $linksFound);
    }

    public function missingLink(
        string $key,
        string $kind,
        string $label,
        array $usedIn,
        string $address
    ): MissingLinkInterface {
        return (new MissingLink())->withData($key, $kind, $label, $usedIn, $address);
    }

    public function preview(array $menus, array $missingLinks, string $shop, string $exportedAt): ImportPreviewInterface
    {
        return (new ImportPreview())->withData($menus, $missingLinks, $shop, $exportedAt);
    }

    public function arrived(MenuInterface $menu, int $versions, int $links): ArrivedMenuInterface
    {
        return new ArrivedMenu($menu, $versions, $links);
    }
}
