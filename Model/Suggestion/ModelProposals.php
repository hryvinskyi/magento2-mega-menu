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
class ModelProposals
{
    /** What changes the most is read first. */
    private const ORDER = ['structure', 'title', 'translation'];

    /**
     * @param array<string,ProposalBuilderInterface> $builders
     */
    public function __construct(private readonly array $builders)
    {
    }

    /**
     * Validate the requested operation and keep one proposal per target and action.
     *
     * @param Input $context
     * @param list<Proposal> $proposals
     * @param TreeInterface $draft
     * @param TreeInterface $base
     * @param Evidence $facts
     * @return list<Pending>
     */
    public function build(
        array $context,
        array $proposals,
        TreeInterface $draft,
        TreeInterface $base,
        array $facts
    ): array {
        $rows = [];
        foreach (array_slice($proposals, 0, 100) as $proposal) {
            $action = $proposal['action'];
            $proposal['text'] = trim($proposal['text']);
            if (($action === 'starter') !== $context['initial'] || !$this->plain($proposal['text'])
                || count($proposal['groups']) > 20) {
                continue;
            }
            foreach ($proposal['groups'] as $group) {
                if (!$this->plain($group['title']) || $group['categories'] === []) {
                    continue 2;
                }
            }
            $tree = $action === 'regroup' ? $base : $draft;
            $builder = $this->builders[$action] ?? throw new \DomainException();
            $row = $builder->build($context, $proposal, $tree, $base, $facts);
            if ($row !== null) {
                $rows[$row['item']['id']] ??= $row;
            }
        }
        usort($rows, static fn (array $a, array $b): int => array_search($a['item']['kind'], self::ORDER, true)
            <=> array_search($b['item']['kind'], self::ORDER, true));

        return $rows;
    }

    /**
     * Check the size and character restrictions for generated text.
     *
     * @param string $text
     * @return bool
     */
    private function plain(string $text): bool
    {
        return trim($text) !== '' && mb_strlen($text) <= 120 && preg_match('/[<>\p{Cc}@]/u', $text) === 0;
    }
}
