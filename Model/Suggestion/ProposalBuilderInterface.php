<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;

/**
 * @phpstan-import-type Context from ProviderInterface as Input
 * @phpstan-import-type Proposal from ProviderInterface
 * @phpstan-import-type Pending from Candidates
 * @phpstan-import-type Evidence from SignalsInterface
 */
interface ProposalBuilderInterface
{
    /**
     * Translate an offer into a change to the supplied tree, or refuse it.
     *
     * @param Input $context
     * @param Proposal $proposal
     * @param TreeInterface $tree
     * @param TreeInterface $live The menu visitors see, or the draft while there is none
     * @param Evidence $facts
     * @return Pending|null
     */
    public function build(
        array $context,
        array $proposal,
        TreeInterface $tree,
        TreeInterface $live,
        array $facts
    ): ?array;
}
