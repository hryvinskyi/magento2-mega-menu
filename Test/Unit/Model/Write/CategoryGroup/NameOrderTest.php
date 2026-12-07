<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Write\CategoryGroup;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\Adapter\IcuNameCollation;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\NameOrder;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CollatorFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteContextFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * "A to Z": the alphabet of the store view's language, over the names shown, compared by the shop's real ICU
 * collation; only the creation of a collator is a double
 */
class NameOrderTest extends TestCase
{
    private function order(string $locale): NameOrder
    {
        return new NameOrder(new StoreViewsFake('de', 1, $locale), new IcuNameCollation(new CollatorFactoryFake()));
    }

    /**
     * @return array<string, array{string, list<string>, list<string>}>
     */
    public static function names(): array
    {
        return [
            'Ukrainian in its alphabet, where І stands between И and К' => [
                'uk_UA',
                ['Яблука', 'Іграшки', 'Аксесуари'],
                ['Аксесуари', 'Іграшки', 'Яблука'],
            ],
            'German, a letter with an umlaut beside its own letter' => [
                'de_DE',
                ['Zubehör', 'Äpfel', 'Bücher'],
                ['Äpfel', 'Bücher', 'Zubehör'],
            ],
            'Swedish, where Ö comes after Z rather than beside O' => [
                'sv_SE',
                ['Öl', 'Zebra', 'Oliv'],
                ['Oliv', 'Zebra', 'Öl'],
            ],
            'case decides nothing: names that differ only in case keep their order' => [
                'en_US',
                ['Bags', 'apple', 'bags'],
                ['apple', 'Bags', 'bags'],
            ],
            'numbers by their value' => ['en_US', ['Size 10', 'Size 2'], ['Size 2', 'Size 10']],
            'a locale the collation cannot read' => [
                'not a locale',
                ['gamma', 'Alpha', 'beta'],
                ['Alpha', 'beta', 'gamma'],
            ],
            'no locale' => ['', ['gamma', 'Alpha', 'beta'], ['Alpha', 'beta', 'gamma']],
        ];
    }

    /**
     * @param list<string> $names
     * @param list<string> $sorted
     */
    #[DataProvider('names')]
    public function testCategoriesAreOrderedAToZInTheAlphabetOfTheStoreViewsLanguage(
        string $locale,
        array $names,
        array $sorted
    ): void {
        $categories = [];
        $titles = [];
        foreach ($names as $index => $name) {
            $categories[] = new CategoryFact(10 + $index, 2, 'Category ' . $index, '', true, true, '');
            $titles[10 + $index] = $name;
        }

        $ordered = $this->order($locale)->sort($categories, $titles, new WriteContextFake());

        self::assertSame($sorted, array_map(
            static fn (CategoryFactInterface $category): string => $titles[$category->getId()],
            $ordered
        ));
    }
}
