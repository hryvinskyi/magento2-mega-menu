<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;

/**
 * What a page needs to know about a written menu before it reads the menu itself, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy: the display rules
 * are a person's conditions, and a generated factory would read a nested `instance` or `argument` key of an array
 * argument as wiring.
 */
class WrittenHead implements WrittenHeadInterface
{
    /**
     * @var int
     */
    private int $menuId = 0;

    /**
     * @var int
     */
    private int $storeId = 0;

    /**
     * @var string
     */
    private string $code = '';

    /**
     * @var string
     */
    private string $revision = '';

    /**
     * @var string
     */
    private string $barHash = '';

    /**
     * @var string
     */
    private string $submenusHash = '';

    /**
     * @var string
     */
    private string $stylesHash = '';

    /**
     * @var array<string, string>
     */
    private array $rules = [];

    /**
     * @var bool
     */
    private bool $pageRules = false;

    /**
     * @var bool
     */
    private bool $submenus = false;

    /**
     * @var list<string>
     */
    private array $blockKinds = [];

    /**
     * @var list<string>
     */
    private array $cacheTags = [];

    /**
     * @var string
     */
    private string $pictureLoading = '';

    /**
     * @var string
     */
    private string $submenuLoading = '';

    /**
     * A copy holding these values
     *
     * @param int $menuId
     * @param int $storeId
     * @param string $code
     * @param string $revision
     * @param string $barHash
     * @param string $submenusHash
     * @param array<string,string> $rules part ID → the stored form of its display rule
     * @param bool $pageRules whether a rule asks about the page being viewed
     * @param bool $submenus whether an entry of the bar opens a submenu
     * @param list<string> $blockKinds
     * @param list<string> $cacheTags
     * @param string $pictureLoading the menu's own choice of when pictures load; '' as the settings say
     * @param string $submenuLoading the menu's own choice of when submenus load; '' as the settings say
     * @param string $stylesHash
     * @return self
     */
    public function withData(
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
    ): self {
        $copy = clone $this;
        $copy->menuId = $menuId;
        $copy->storeId = $storeId;
        $copy->code = $code;
        $copy->revision = $revision;
        $copy->barHash = $barHash;
        $copy->submenusHash = $submenusHash;
        $copy->rules = $rules;
        $copy->pageRules = $pageRules;
        $copy->submenus = $submenus;
        $copy->blockKinds = $blockKinds;
        $copy->cacheTags = $cacheTags;
        $copy->pictureLoading = $pictureLoading;
        $copy->submenuLoading = $submenuLoading;
        $copy->stylesHash = $stylesHash;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getMenuId(): int
    {
        return $this->menuId;
    }

    /**
     * @inheritDoc
     */
    public function getStoreId(): int
    {
        return $this->storeId;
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
    public function getRevision(): string
    {
        return $this->revision;
    }

    /**
     * @inheritDoc
     */
    public function getBarHash(): string
    {
        return $this->barHash;
    }

    /**
     * @inheritDoc
     */
    public function getSubmenusHash(): string
    {
        return $this->submenusHash;
    }

    /**
     * @inheritDoc
     */
    public function getStylesHash(): string
    {
        return $this->stylesHash;
    }

    /**
     * @inheritDoc
     */
    public function getRules(): array
    {
        return $this->rules;
    }

    /**
     * @inheritDoc
     */
    public function hasPageRules(): bool
    {
        return $this->pageRules;
    }

    /**
     * @inheritDoc
     */
    public function hasSubmenus(): bool
    {
        return $this->submenus;
    }

    /**
     * @inheritDoc
     */
    public function getBlockKinds(): array
    {
        return $this->blockKinds;
    }

    /**
     * @inheritDoc
     */
    public function getCacheTags(): array
    {
        return $this->cacheTags;
    }

    /**
     * @inheritDoc
     */
    public function getPictures(): string
    {
        return $this->pictureLoading;
    }

    /**
     * @inheritDoc
     */
    public function getSubmenus(): string
    {
        return $this->submenuLoading;
    }
}
