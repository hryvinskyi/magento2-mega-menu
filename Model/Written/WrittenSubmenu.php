<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenSubmenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * What opens under an entry of a written menu — a dropdown, a panel or tabs — immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy.
 */
class WrittenSubmenu implements WrittenSubmenuInterface
{
    /**
     * @var string
     */
    private string $kind = self::DROPDOWN;

    /**
     * @var bool
     */
    private bool $fullWidth = false;

    /**
     * @var list<WrittenEntryInterface>
     */
    private array $entries = [];

    /**
     * @var list<WrittenColumnInterface>
     */
    private array $columns = [];

    /**
     * @var list<WrittenTabInterface>
     */
    private array $tabs = [];

    /**
     * A copy holding these values
     *
     * @param string $kind one of the kinds the contract names
     * @param bool $fullWidth
     * @param list<WrittenEntryInterface> $entries of a dropdown
     * @param list<WrittenColumnInterface> $columns of a panel
     * @param list<WrittenTabInterface> $tabs
     * @return self
     */
    public function withData(string $kind, bool $fullWidth, array $entries, array $columns, array $tabs): self
    {
        $copy = clone $this;
        $copy->kind = $kind;
        $copy->fullWidth = $fullWidth;
        $copy->entries = $entries;
        $copy->columns = $columns;
        $copy->tabs = $tabs;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function isFullWidth(): bool
    {
        return $this->fullWidth;
    }

    /**
     * @inheritDoc
     */
    public function getEntries(): array
    {
        return $this->entries;
    }

    /**
     * @inheritDoc
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * @inheritDoc
     */
    public function getTabs(): array
    {
        return $this->tabs;
    }
}
