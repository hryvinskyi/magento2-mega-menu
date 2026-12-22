<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion\Search;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchEvidence;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\TermMatches;
use Hryvinskyi\MegaMenu\Model\Suggestion\Search\WordForms;
use PHPUnit\Framework\TestCase;

class SearchEvidenceTest extends TestCase
{
    public function testACategoryIsJudgedByItsMostSearchedWordsInAllTheirSpellings(): void
    {
        $evidence = (new SearchEvidence(new TermMatches(new WordForms(['en' => ['s' => '']]))))->of([
            ['term' => 'strap', 'searches' => 150, 'origins' => [0 => 50, 10 => 100]],
            ['term' => 'work bag', 'searches' => 90, 'origins' => [0 => 90]],
            ['term' => 'leather', 'searches' => 60, 'origins' => [20 => 60]],
            ['term' => 'straps', 'searches' => 34, 'origins' => [10 => 30, 20 => 4]],
        ], [5 => 'Leather Straps', 6 => 'Bags'], 'en_US');
        self::assertSame(
            [5 => ['term' => 'strap', 'searches' => 184, 'origins' => [0 => 50, 10 => 130, 20 => 4]]],
            $evidence['categories']
        );
        self::assertSame([
            ['term' => 'strap', 'searches' => 150, 'category' => 5],
            ['term' => 'work bag', 'searches' => 90, 'category' => 0],
            ['term' => 'leather', 'searches' => 60, 'category' => 5],
            ['term' => 'straps', 'searches' => 34, 'category' => 5],
        ], $evidence['terms']);
    }
}
