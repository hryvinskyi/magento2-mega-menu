<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * A block of a column as one store view shows it, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy: what only its
 * kind knows and the screens it is hidden on carry names a person typed, and a generated factory would read a nested
 * `instance` or `argument` key of an array argument as wiring.
 */
class WrittenBlock implements WrittenBlockInterface
{
    /**
     * @var string
     */
    private string $key = '';

    /**
     * @var string
     */
    private string $partId = '';

    /**
     * @var string
     */
    private string $kind = '';

    /**
     * @var string
     */
    private string $title = '';

    /**
     * @var list<WrittenEntryInterface>
     */
    private array $entries = [];

    /**
     * @var WrittenEntryInterface|null
     */
    private ?WrittenEntryInterface $all = null;

    /**
     * @var WrittenPictureInterface|null
     */
    private ?WrittenPictureInterface $picture = null;

    /**
     * @var WrittenLinkInterface|null
     */
    private ?WrittenLinkInterface $link = null;

    /**
     * @var array<string, string|int|bool|list<int>|list<string>>
     */
    private array $values = [];

    /**
     * @var array<string, list<string>>
     */
    private array $hidden = [];

    /**
     * @var list<string>
     */
    private array $cacheTags = [];

    /**
     * @var WrittenDesignInterface|null
     */
    private ?WrittenDesignInterface $design = null;

    /**
     * A copy holding these values
     *
     * @param string $key
     * @param string $partId
     * @param string $kind
     * @param string $title
     * @param list<WrittenEntryInterface> $entries
     * @param WrittenEntryInterface|null $all
     * @param WrittenPictureInterface|null $picture
     * @param WrittenLinkInterface|null $link
     * @param array<string,string|int|bool|list<int>|list<string>> $values
     * @param array<string,list<string>> $hidden
     * @param list<string> $cacheTags
     * @param WrittenDesignInterface|null $design
     * @return self
     */
    public function withData(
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
    ): self {
        $copy = clone $this;
        $copy->key = $key;
        $copy->partId = $partId;
        $copy->kind = $kind;
        $copy->title = $title;
        $copy->entries = $entries;
        $copy->all = $all;
        $copy->picture = $picture;
        $copy->link = $link;
        $copy->values = $values;
        $copy->hidden = $hidden;
        $copy->cacheTags = $cacheTags;
        $copy->design = $design;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getKey(): string
    {
        return $this->key;
    }

    /**
     * @inheritDoc
     */
    public function getPartId(): string
    {
        return $this->partId;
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
    public function getTitle(): string
    {
        return $this->title;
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
    public function getAll(): ?WrittenEntryInterface
    {
        return $this->all;
    }

    /**
     * @inheritDoc
     */
    public function getPicture(): ?WrittenPictureInterface
    {
        return $this->picture;
    }

    /**
     * @inheritDoc
     */
    public function getLink(): ?WrittenLinkInterface
    {
        return $this->link;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getHidden(): array
    {
        return $this->hidden;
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
    public function getDesign(): ?WrittenDesignInterface
    {
        return $this->design;
    }
}
