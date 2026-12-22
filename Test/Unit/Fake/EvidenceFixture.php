<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Suggestion\SignalsInterface;

/**
 * What a shop's numbers say about a menu, as a test needs it
 *
 * @phpstan-import-type Category from SignalsInterface
 * @phpstan-import-type Evidence from SignalsInterface
 * @phpstan-import-type Term from SignalsInterface
 */
class EvidenceFixture
{
    /**
     * A shop in English with nothing counted yet, its root category 2
     *
     * @param list<Category> $categories
     * @param array<int|string,int> $hits Clicks by item of the bar
     * @param list<Term> $terms
     * @param array<string,string> $languages Store view code → its locale
     * @param string $code The store view the evidence is about
     * @param list<string>|null $lasting The items that stood in the bar all the time; null for every item with clicks
     * @return Evidence
     */
    public static function of(
        array $categories = [],
        array $hits = [],
        array $terms = [],
        array $languages = ['default' => 'en_US'],
        string $code = 'default',
        ?array $lasting = null
    ): array {
        return [
            'from' => '2026-03-01', 'to' => '2026-03-30', 'root' => 2, 'code' => $code,
            'locale' => $languages[$code] ?? '', 'defaultLocale' => $languages['default'] ?? '',
            'languages' => $languages, 'hits' => $hits, 'destinations' => $hits, 'categories' => $categories,
            'lasting' => array_fill_keys($lasting ?? array_map(strval(...), array_keys($hits)), true),
            'terms' => $terms,
            'read' => ['terms' => count($terms), 'searches' => array_sum(array_column($terms, 'searches'))],
        ];
    }

    /**
     * A category with three products
     *
     * @param int $id
     * @param int $parent
     * @param string $name
     * @param int $searches
     * @param string $term
     * @param array<int,int> $origins
     * @return Category
     */
    public static function category(
        int $id,
        int $parent,
        string $name,
        int $searches = 0,
        string $term = '',
        array $origins = []
    ): array {
        return ['id' => $id, 'parent' => $parent, 'name' => $name, 'products' => 3, 'hidden' => false,
            'searches' => $searches, 'term' => $term, 'origins' => $origins];
    }
}
