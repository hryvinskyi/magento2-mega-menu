<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;

/**
 * One menu of an export file as the preview describes it; created empty, then filled with what was read
 */
class ImportedMenu implements ImportedMenuInterface
{
    /**
     * @var string
     */
    private string $name = '';

    /**
     * @var string
     */
    private string $code = '';

    /**
     * @var list<string>
     */
    private array $versionNames = [];

    /**
     * @var list<string>
     */
    private array $datedCampaigns = [];

    /**
     * @var int
     */
    private int $barItems = 0;

    /**
     * @var int
     */
    private int $barItemsWithSubmenu = 0;

    /**
     * @var int
     */
    private int $links = 0;

    /**
     * @var int
     */
    private int $linksFound = 0;

    /**
     * A copy holding what was read
     *
     * @param string $name
     * @param string $code
     * @param list<string> $versionNames
     * @param list<string> $datedCampaigns
     * @param int $barItems
     * @param int $barItemsWithSubmenu
     * @param int $links
     * @param int $linksFound
     * @return self
     */
    public function withData(
        string $name,
        string $code,
        array $versionNames,
        array $datedCampaigns,
        int $barItems,
        int $barItemsWithSubmenu,
        int $links,
        int $linksFound
    ): self {
        $copy = clone $this;
        $copy->name = $name;
        $copy->code = $code;
        $copy->versionNames = $versionNames;
        $copy->datedCampaigns = $datedCampaigns;
        $copy->barItems = $barItems;
        $copy->barItemsWithSubmenu = $barItemsWithSubmenu;
        $copy->links = $links;
        $copy->linksFound = $linksFound;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getVersionNames(): array
    {
        return $this->versionNames;
    }

    /**
     * @inheritDoc
     */
    public function getDatedCampaigns(): array
    {
        return $this->datedCampaigns;
    }

    /**
     * @inheritDoc
     */
    public function getBarItems(): int
    {
        return $this->barItems;
    }

    /**
     * @inheritDoc
     */
    public function getBarItemsWithSubmenu(): int
    {
        return $this->barItemsWithSubmenu;
    }

    /**
     * @inheritDoc
     */
    public function getLinks(): int
    {
        return $this->links;
    }

    /**
     * @inheritDoc
     */
    public function getLinksFound(): int
    {
        return $this->linksFound;
    }
}
