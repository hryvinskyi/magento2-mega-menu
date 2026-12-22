<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Factory;

use Hryvinskyi\MegaMenu\Model\Transfer\ArrivedMenuFactory;
use Hryvinskyi\MegaMenu\Model\Transfer\ImportedMenuFactory;
use Hryvinskyi\MegaMenu\Model\Transfer\ImportPreviewFactory;
use Hryvinskyi\MegaMenu\Model\Transfer\MissingLinkFactory;
use Hryvinskyi\MegaMenu\Model\Transfer\TransferFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportPreviewInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * The values of an import's preview and of the import, from the generated factories: a preview's value is created
 * empty, then filled, so nothing read from a file reaches a factory as an array argument; a menu that arrived is
 * created from the menu and two counts, an object and scalars, which the factory passes on as they are
 */
class TransferFactoryAdapter implements TransferFactoryInterface
{
    /**
     * @param ImportedMenuFactory $menus
     * @param MissingLinkFactory $missingLinks
     * @param ImportPreviewFactory $previews
     * @param ArrivedMenuFactory $arrivals
     */
    public function __construct(
        private readonly ImportedMenuFactory $menus,
        private readonly MissingLinkFactory $missingLinks,
        private readonly ImportPreviewFactory $previews,
        private readonly ArrivedMenuFactory $arrivals
    ) {
    }

    /**
     * @inheritDoc
     */
    public function menu(
        string $name,
        string $code,
        array $versionNames,
        array $datedCampaigns,
        int $barItems,
        int $barItemsWithSubmenu,
        int $links,
        int $linksFound
    ): ImportedMenuInterface {
        return $this->menus->create()->withData(
            $name,
            $code,
            $versionNames,
            $datedCampaigns,
            $barItems,
            $barItemsWithSubmenu,
            $links,
            $linksFound
        );
    }

    /**
     * @inheritDoc
     */
    public function missingLink(string $key, array $link, MissingLinkChoice $suggested): MissingLinkInterface
    {
        return $this->missingLinks->create()->withData($key, $link, $suggested);
    }

    /**
     * @inheritDoc
     */
    public function preview(array $menus, array $missingLinks, string $shop, string $exportedAt): ImportPreviewInterface
    {
        return $this->previews->create()->withData($menus, $missingLinks, $shop, $exportedAt);
    }

    /**
     * @inheritDoc
     */
    public function arrived(MenuInterface $menu, int $versions, int $links): ArrivedMenuInterface
    {
        return $this->arrivals->create(['menu' => $menu, 'versions' => $versions, 'links' => $links]);
    }
}
