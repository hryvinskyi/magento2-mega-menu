<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\PortableReferenceInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceResolverInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceSearchInterface;

/**
 * The kinds of reference the shop has, by code
 *
 * Filled through the container configuration (argument `kinds`); a module adds a kind with an item of its own. A
 * kind is handed out in the one role the caller needs, so no caller holds a kind it could use for anything else.
 * Searching is a role a kind may take on and most do not, so the kinds that can search are the ones that answer to
 * it; the rest are left out of that list and never asked.
 */
class LinkKinds implements
    KnownReferenceKindsInterface,
    ReferenceCheckersInterface,
    ReferenceResolversInterface,
    PortableReferencesInterface,
    DescribedReferencesInterface,
    SearchedReferencesInterface
{
    /**
     * @var array<string, LinkKindInterface>
     */
    private array $kinds = [];

    /**
     * @param array<array-key,LinkKindInterface> $kinds each found by its own code
     */
    public function __construct(array $kinds = [])
    {
        foreach ($kinds as $kind) {
            $this->kinds[$kind->getCode()] = $kind;
        }
    }

    /**
     * @inheritDoc
     */
    public function has(string $code): bool
    {
        return isset($this->kinds[$code]);
    }

    /**
     * @inheritDoc
     */
    public function checkerOf(string $code): ReferenceCheckInterface
    {
        return $this->kindOf($code);
    }

    /**
     * @inheritDoc
     */
    public function resolverOf(string $code): ReferenceResolverInterface
    {
        return $this->kindOf($code);
    }

    /**
     * @inheritDoc
     */
    public function portableOf(string $code): PortableReferenceInterface
    {
        return $this->kindOf($code);
    }

    /**
     * @inheritDoc
     */
    public function describeAll(): array
    {
        $described = [];
        foreach ($this->kinds as $kind) {
            $description = $kind->describe();
            if ($description !== null) {
                $described[] = $description;
            }
        }

        return $described;
    }

    /**
     * @inheritDoc
     */
    public function searches(): array
    {
        $searches = [];
        foreach ($this->kinds as $kind) {
            if ($kind instanceof ReferenceSearchInterface) {
                $searches[] = $kind;
            }
        }

        return $searches;
    }

    /**
     * The kind with this code
     *
     * @param string $code
     * @return LinkKindInterface
     * @throws \InvalidArgumentException When no kind has the code
     */
    private function kindOf(string $code): LinkKindInterface
    {
        return $this->kinds[$code]
            ?? throw new \InvalidArgumentException(sprintf('No kind of reference is registered as "%s".', $code));
    }
}
