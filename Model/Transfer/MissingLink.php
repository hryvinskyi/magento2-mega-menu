<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;

/**
 * A link of an export file to a thing this shop does not have; created empty, then filled with what was read
 */
class MissingLink implements MissingLinkInterface
{
    /**
     * @var string
     */
    private string $key = '';

    /**
     * @var string
     */
    private string $kind = '';

    /**
     * @var string
     */
    private string $label = '';

    /**
     * @var list<string>
     */
    private array $usedIn = [];

    /**
     * @var string
     */
    private string $address = '';

    /**
     * A copy holding what was read
     *
     * @param string $key
     * @param string $kind
     * @param string $label
     * @param list<string> $usedIn
     * @param string $address
     * @return self
     */
    public function withData(string $key, string $kind, string $label, array $usedIn, string $address): self
    {
        $copy = clone $this;
        $copy->key = $key;
        $copy->kind = $kind;
        $copy->label = $label;
        $copy->usedIn = $usedIn;
        $copy->address = $address;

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
        return $this->kind;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function getUsedIn(): array
    {
        return $this->usedIn;
    }

    /**
     * @inheritDoc
     */
    public function getAddress(): string
    {
        return $this->address;
    }
}
