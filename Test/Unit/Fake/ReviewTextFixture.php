<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewText;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\Figures;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\FirstDraftWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\GroupWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\MissingCategoryWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\PanelLinkWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\QuietItemWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\RegroupingWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\ShorterTitleWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\TranslationWords;
use Hryvinskyi\MegaMenu\Model\Suggestion\Words\WhereALinkGoes;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\Framework\Locale\ResolverInterface;

/**
 * The words of every kind of suggestion as the container registers them, for a reader of one language
 *
 * @phpstan-import-type Item from SuggestionsInterface
 * @phpstan-import-type Pending from Candidates
 */
class ReviewTextFixture
{
    /**
     * @param ResolverInterface $reader
     * @return ReviewText
     */
    public static function text(ResolverInterface $reader): ReviewText
    {
        $figures = new Figures(new NumberFormatterFactoryFake(), $reader);
        $where = new WhereALinkGoes($figures);
        $groups = new GroupWords($figures);
        $missing = new MissingCategoryWords($figures, $where);

        return new ReviewText([
            'panel' => new PanelLinkWords($figures, $where),
            'searches' => $missing,
            'products' => $missing,
            'clicks' => new QuietItemWords($figures),
            'translation' => new TranslationWords($figures),
            'title' => new ShorterTitleWords($figures),
            'regroup' => new RegroupingWords($figures, $groups),
            'starter' => new FirstDraftWords($figures, $groups),
        ]);
    }

    /**
     * A suggestion as it is stored
     *
     * @param string $key
     * @param 'add'|'move'|'regroup'|'starter'|'title'|'translation' $action
     * @param array<string,string> $texts
     * @param array<string,int> $numbers
     * @param array<string,list<string>> $lists
     * @param int $value
     * @param int $total
     * @param string $current
     * @param string $proposed
     * @return Pending
     */
    public static function row(
        string $key,
        string $action,
        array $texts = [],
        array $numbers = [],
        array $lists = [],
        int $value = 0,
        int $total = 0,
        string $current = '',
        string $proposed = ''
    ): array {
        return [
            'item' => ['id' => $key, 'action' => $action, 'ai' => !in_array($action, ['add', 'move'], true),
                'kind' => in_array($action, ['title', 'translation'], true) ? $action : 'structure',
                'target' => 'part', 'current' => $current, 'proposed' => $proposed, 'location' => '', 'reason' => ''],
            'reasonKey' => $key, 'facts' => ['texts' => $texts, 'numbers' => $numbers, 'lists' => $lists],
            'changes' => '', 'value' => $value, 'total' => $total,
        ];
    }
}
