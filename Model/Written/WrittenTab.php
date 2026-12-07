<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenColumnInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenTabInterface;

/**
 * One tab of a tabbed submenu: a category, its link, its count and the columns written for it, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy.
 */
class WrittenTab implements WrittenTabInterface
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
    private string $title = '';

    /**
     * @var WrittenLinkInterface|null
     */
    private ?WrittenLinkInterface $link = null;

    /**
     * @var int|null
     */
    private ?int $count = null;

    /**
     * @var list<WrittenColumnInterface>
     */
    private array $columns = [];

    /**
     * A copy holding these values
     *
     * @param string $key
     * @param string $partId
     * @param string $title
     * @param WrittenLinkInterface|null $link
     * @param int|null $count
     * @param list<WrittenColumnInterface> $columns
     * @return self
     */
    public function withData(
        string $key,
        string $partId,
        string $title,
        ?WrittenLinkInterface $link,
        ?int $count,
        array $columns
    ): self {
        $copy = clone $this;
        $copy->key = $key;
        $copy->partId = $partId;
        $copy->title = $title;
        $copy->link = $link;
        $copy->count = $count;
        $copy->columns = $columns;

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
    public function getTitle(): string
    {
        return $this->title;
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
    public function getCount(): ?int
    {
        return $this->count;
    }

    /**
     * @inheritDoc
     */
    public function getColumns(): array
    {
        return $this->columns;
    }
}
