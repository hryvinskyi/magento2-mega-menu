<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Editing;

use Hryvinskyi\MegaMenu\Model\Reference\DescribedReferencesInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKinds;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\SubmenuStructures;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionsInterface;

/**
 * Asks every pool of kinds the shop has what the kinds in it say about themselves
 *
 * It collects and nothing else: a kind that describes itself as nothing is left out, and no description is made
 * here for a kind that answered none.
 */
class KindDescriptions implements KindDescriptionsInterface
{
    /**
     * @param PartKinds $parts
     * @param SubmenuStructures $submenus
     * @param DescribedReferencesInterface $references
     */
    public function __construct(
        private readonly PartKinds $parts,
        private readonly SubmenuStructures $submenus,
        private readonly DescribedReferencesInterface $references
    ) {
    }

    /**
     * @inheritDoc
     */
    public function parts(): array
    {
        return $this->parts->describeAll();
    }

    /**
     * @inheritDoc
     */
    public function submenus(): array
    {
        return $this->submenus->describeAll();
    }

    /**
     * @inheritDoc
     */
    public function references(): array
    {
        return $this->references->describeAll();
    }
}
