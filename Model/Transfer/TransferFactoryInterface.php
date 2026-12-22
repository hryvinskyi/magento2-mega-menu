<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportPreviewInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * Creates the values the preview of an import and the import answer with; each method creates one object and
 * computes nothing
 *
 * @phpstan-import-type Missing from \Hryvinskyi\MegaMenu\Model\Transfer\Read\ReferenceSurvey
 */
interface TransferFactoryInterface
{
    /**
     * One menu of a file
     *
     * @param string $name
     * @param string $code
     * @param list<string> $versionNames
     * @param list<string> $datedCampaigns
     * @param int $barItems
     * @param int $barItemsWithSubmenu
     * @param int $links
     * @param int $linksFound
     * @return ImportedMenuInterface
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
    ): ImportedMenuInterface;

    /**
     * A link to a thing this shop does not have
     *
     * @param string $key
     * @param Missing $link What the survey of the file found of it
     * @param MissingLinkChoice $suggested
     * @return MissingLinkInterface
     */
    public function missingLink(string $key, array $link, MissingLinkChoice $suggested): MissingLinkInterface;

    /**
     * The preview of a file
     *
     * @param list<ImportedMenuInterface> $menus
     * @param list<MissingLinkInterface> $missingLinks
     * @param string $shop Where the file was exported from; '' when it names no host to trust
     * @param string $exportedAt When it was exported, in UTC; '' when it names no instant in the export's format
     * @return ImportPreviewInterface
     */
    public function preview(
        array $menus,
        array $missingLinks,
        string $shop,
        string $exportedAt
    ): ImportPreviewInterface;

    /**
     * A menu an import created, with what it arrived with
     *
     * @param MenuInterface $menu
     * @param int $versions
     * @param int $links
     * @return ArrivedMenuInterface
     */
    public function arrived(MenuInterface $menu, int $versions, int $links): ArrivedMenuInterface;
}
