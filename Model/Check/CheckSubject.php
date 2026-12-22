<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;

/**
 * What the checks of a menu look at, immutable
 *
 * A new instance holds nothing; withSubject() answers a filled copy, with the store views in ascending order, each
 * once.
 */
class CheckSubject implements CheckSubjectInterface
{
    /**
     * @var int
     */
    private int $menuId = 0;

    /**
     * @var DraftContentInterface|null
     */
    private ?DraftContentInterface $content = null;

    /**
     * @var list<int>
     */
    private array $storeIds = [];

    /**
     * @var string
     */
    private string $draftToken = '';

    /**
     * A copy holding this subject
     *
     * @param int $menuId
     * @param DraftContentInterface $content
     * @param list<int> $storeIds
     * @param string $draftToken
     * @return self
     */
    public function withSubject(int $menuId, DraftContentInterface $content, array $storeIds, string $draftToken): self
    {
        $storeIds = array_values(array_unique($storeIds));
        sort($storeIds);
        $copy = clone $this;
        $copy->menuId = $menuId;
        $copy->content = $content;
        $copy->storeIds = $storeIds;
        $copy->draftToken = $draftToken;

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
     *
     * @throws \LogicException When the subject was never filled, which no factory hands out
     */
    public function getContent(): DraftContentInterface
    {
        return $this->content ?? throw new \LogicException('The check subject holds no draft: it was never filled.');
    }

    /**
     * @inheritDoc
     */
    public function getDraftToken(): string
    {
        return $this->draftToken;
    }

    /**
     * @inheritDoc
     */
    public function getStoreIds(): array
    {
        return $this->storeIds;
    }
}
