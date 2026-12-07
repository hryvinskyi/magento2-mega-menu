<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenEntryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * A menu's live tree as one store view shows it, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy.
 */
class WrittenMenu implements WrittenMenuInterface
{
    /**
     * @var WrittenHeadInterface|null
     */
    private ?WrittenHeadInterface $head = null;

    /**
     * @var string
     */
    private string $name = '';

    /**
     * @var MenuDesignInterface|null
     */
    private ?MenuDesignInterface $design = null;

    /**
     * @var list<WrittenEntryInterface>
     */
    private array $entries = [];

    /**
     * A copy holding these values
     *
     * @param WrittenHeadInterface $head
     * @param string $name
     * @param MenuDesignInterface $design
     * @param list<WrittenEntryInterface> $entries the bar
     * @return self
     */
    public function withData(
        WrittenHeadInterface $head,
        string $name,
        MenuDesignInterface $design,
        array $entries
    ): self {
        $copy = clone $this;
        $copy->head = $head;
        $copy->name = $name;
        $copy->design = $design;
        $copy->entries = $entries;

        return $copy;
    }

    /**
     * @inheritDoc
     * @throws \LogicException When the menu was never filled
     */
    public function getHead(): WrittenHeadInterface
    {
        return $this->head ?? throw new \LogicException('A written menu is read before it was filled.');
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
     * @throws \LogicException When the menu was never filled
     */
    public function getDesign(): MenuDesignInterface
    {
        return $this->design ?? throw new \LogicException('A written menu is read before it was filled.');
    }

    /**
     * @inheritDoc
     */
    public function getEntries(): array
    {
        return $this->entries;
    }
}
