<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * A link of an export file to a thing this shop does not have; created empty, then filled with what was read
 *
 * @phpstan-import-type Missing from \Hryvinskyi\MegaMenu\Model\Transfer\Read\ReferenceSurvey
 */
class MissingLink implements MissingLinkInterface
{
    /**
     * @var string
     */
    private string $key = '';

    /**
     * @var Missing
     */
    private array $link = [
        'kind' => '',
        'label' => '',
        'address' => '',
        'usedIn' => [],
        'submenu' => false,
        'block' => false,
        'holders' => [],
    ];

    /**
     * @var MissingLinkChoice
     */
    private MissingLinkChoice $suggested = MissingLinkChoice::LeaveOut;

    /**
     * A copy holding what was read
     *
     * @param string $key
     * @param Missing $link
     * @param MissingLinkChoice $suggested
     * @return self
     */
    public function withData(string $key, array $link, MissingLinkChoice $suggested): self
    {
        $copy = clone $this;
        $copy->key = $key;
        $copy->link = $link;
        $copy->suggested = $suggested;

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
    public function getKind(): string
    {
        return $this->link['kind'];
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->link['label'];
    }

    /**
     * @inheritDoc
     */
    public function getUsedIn(): array
    {
        return $this->link['usedIn'];
    }

    /**
     * @inheritDoc
     */
    public function getAddress(): string
    {
        return $this->link['address'];
    }

    /**
     * @inheritDoc
     */
    public function getSuggestedChoice(): MissingLinkChoice
    {
        return $this->suggested;
    }

    /**
     * @inheritDoc
     */
    public function takesSubmenu(): bool
    {
        return $this->link['submenu'];
    }

    /**
     * @inheritDoc
     */
    public function takesBlock(): bool
    {
        return $this->link['block'];
    }

    /**
     * @inheritDoc
     */
    public function getHolders(): array
    {
        return $this->link['holders'];
    }
}
