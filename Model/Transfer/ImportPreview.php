<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportPreviewInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;

/**
 * What an export file holds, read before anything of it is written; created empty, then filled
 */
class ImportPreview implements ImportPreviewInterface
{
    /**
     * @var list<ImportedMenuInterface>
     */
    private array $menus = [];

    /**
     * @var list<MissingLinkInterface>
     */
    private array $missingLinks = [];

    /**
     * @var string
     */
    private string $shop = '';

    /**
     * @var string
     */
    private string $exportedAt = '';

    /**
     * A copy holding what was read
     *
     * @param list<ImportedMenuInterface> $menus
     * @param list<MissingLinkInterface> $missingLinks
     * @param string $shop
     * @param string $exportedAt
     * @return self
     */
    public function withData(array $menus, array $missingLinks, string $shop, string $exportedAt): self
    {
        $copy = clone $this;
        $copy->menus = $menus;
        $copy->missingLinks = $missingLinks;
        $copy->shop = $shop;
        $copy->exportedAt = $exportedAt;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getMenus(): array
    {
        return $this->menus;
    }

    /**
     * @inheritDoc
     */
    public function getMissingLinks(): array
    {
        return $this->missingLinks;
    }

    /**
     * @inheritDoc
     */
    public function getShop(): string
    {
        return $this->shop;
    }

    /**
     * @inheritDoc
     */
    public function getExportedAt(): string
    {
        return $this->exportedAt;
    }
}
