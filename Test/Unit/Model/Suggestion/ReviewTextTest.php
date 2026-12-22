<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReviewTextFixture;
use Magento\Framework\Locale\ResolverInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** @phpstan-import-type Pending from Candidates */
class ReviewTextTest extends TestCase
{
    /** @return array<string,array{Pending,array<string,mixed>}> */
    public static function suggestions(): array
    {
        $straps = ['term' => 'strap', 'category' => 'Straps', 'item' => 'Bags', 'home' => 'Accessories',
            'path' => 'Accessories › Straps', 'heading' => 'Looking after it'];
        $place = ['category' => 21, 'share' => 71, 'distance' => 3, 'column' => 2];
        $groups = ['titles' => ['Everyday', 'Work', 'Travel'],
            'members' => ['Totes, Crossbody bags, Belt bags', 'Satchels, Backpacks', 'Weekenders']];

        return [
            'a category searched for from another panel' => [
                ReviewTextFixture::row('panel', 'add', $straps, $place, [], 184),
                [
                    'title' => 'Add “Straps” to the Bags panel',
                    'reason' => '184 searches for “strap” in the last 30 days, and 71% of them began on a page under'
                        . ' Bags. Straps sits under Accessories, three clicks away from Bags.',
                    'steps' => [['icon' => 'add', 'text' => 'A link to Accessories › Straps is added under “Looking'
                        . ' after it”, in the second column of Bags.']],
                    'note' => 'It stays under Accessories as well.',
                    'done' => '“Straps” was added to the Bags panel in the draft.',
                ],
            ],
            'a top category, for a list without a heading' => [
                ReviewTextFixture::row(
                    'panel',
                    'add',
                    ['home' => '', 'heading' => '', 'path' => 'Straps'] + $straps,
                    ['distance' => 2] + $place,
                    [],
                    1184
                ),
                [
                    'reason' => '1,184 searches for “strap” in the last 30 days, and 71% of them began on a page under'
                        . ' Bags. Straps is a top category, two clicks away from Bags.',
                    'steps' => [['icon' => 'add', 'text' => 'A link to Straps is added to the list in the second column'
                        . ' of Bags.']],
                    'note' => 'It stays where it is in the catalogue as well.',
                ],
            ],
            'a category right beside the panel' => [
                ReviewTextFixture::row(
                    'panel',
                    'add',
                    ['home' => 'Bags'] + $straps,
                    ['distance' => 1] + $place,
                    [],
                    184
                ),
                [
                    'reason' => '184 searches for “strap” in the last 30 days, and 71% of them began on a page under'
                        . ' Bags. Straps sits under Bags, one click away from Bags.',
                ],
            ],
            'a category that is searched for and nowhere in the menu' => [
                ReviewTextFixture::row('searches', 'add', $straps, $place, [], 8),
                [
                    'title' => 'Add “Straps” to the menu',
                    'reason' => '8 searches for “strap” in the last 30 days, and nothing in the menu leads to'
                        . ' Accessories › Straps.',
                    'done' => '“Straps” was added to the draft.',
                ],
            ],
            'a category with one product, for a menu without a list' => [
                ReviewTextFixture::row(
                    'products',
                    'add',
                    ['item' => '', 'heading' => '', 'term' => ''] + $straps,
                    ['column' => 0] + $place,
                    [],
                    1
                ),
                [
                    'reason' => 'Accessories › Straps lists 1 product, and nothing in the menu leads to it.',
                    'steps' => [['icon' => 'add', 'text' => 'Straps becomes the last item of the bar.']],
                ],
            ],
            'an item of the bar that is hardly used' => [
                ReviewTextFixture::row('clicks', 'move', ['item' => 'Journal', 'into' => 'About'], [], [], 212, 48630),
                [
                    'title' => 'Move “Journal” out of the bar',
                    'reason' => '212 of 48,630 clicks in 30 days: 0.4%.',
                    'steps' => [
                        ['icon' => 'remove', 'text' => 'Journal leaves the bar.'],
                        ['icon' => 'add', 'text' => 'It becomes the last link under About.'],
                    ],
                    'note' => '',
                    'done' => '“Journal” was moved under About in the draft.',
                ],
            ],
            'a heading shown in another language' => [
                ReviewTextFixture::row(
                    'translation',
                    'translation',
                    ['place' => 'heading', 'item' => 'Bags', 'language' => 'en_US'],
                    ['draft' => 0, 'shown' => 1],
                    [],
                    0,
                    0,
                    'By style',
                    'Według fasonu'
                ),
                [
                    'title' => '“By style” in Polski',
                    'reason' => 'Heading in Bags. It shows in English there today.',
                    'labels' => ['current' => 'English', 'proposed' => 'Polski'],
                ],
            ],
            'an item of the bar only the draft has' => [
                ReviewTextFixture::row(
                    'translation',
                    'translation',
                    ['place' => 'bar', 'item' => '', 'language' => 'en_US'],
                    ['draft' => 1, 'shown' => 1]
                ),
                ['reason' => 'Item of the bar, in the draft. It shows in English there today.'],
            ],
            'a title typed for another store view only' => [
                ReviewTextFixture::row(
                    'translation',
                    'translation',
                    ['place' => 'link', 'item' => 'Bags', 'language' => 'de_DE'],
                    ['draft' => 0, 'shown' => 0]
                ),
                [
                    'reason' => 'Link in Bags. It has no title there today.',
                    'labels' => ['current' => 'German', 'proposed' => 'Polski'],
                ],
            ],
            'the longest title of the bar' => [
                ReviewTextFixture::row(
                    'title',
                    'title',
                    ['place' => 'bar', 'item' => ''],
                    ['letters' => 18, 'longest' => 1, 'linked' => 1],
                    [],
                    0,
                    0,
                    'Geschenkgutscheine',
                    'Gutscheine'
                ),
                [
                    'title' => 'A shorter title for “Geschenkgutscheine”',
                    'reason' => 'Eighteen letters, the longest title in the Polski bar.',
                    'note' => 'Changes the title in the menu only. The category keeps its name.',
                    'labels' => ['current' => 'In the catalogue', 'proposed' => 'In this menu'],
                    'done' => 'The Polski title was changed in the draft.',
                ],
            ],
            'a title that was typed, inside a panel' => [
                ReviewTextFixture::row(
                    'title',
                    'title',
                    ['place' => 'heading', 'item' => 'Bags'],
                    ['letters' => 16, 'longest' => 0, 'linked' => 0]
                ),
                [
                    'reason' => 'Sixteen letters, in the Bags panel.',
                    'note' => 'Changes the title in the menu only.',
                    'labels' => ['current' => 'Today', 'proposed' => 'In this menu'],
                ],
            ],
            'a regrouping that answers what visitors search for' => [
                ReviewTextFixture::row(
                    'regroup',
                    'regroup',
                    ['item' => 'Bags', 'way' => 'by use'],
                    ['searches' => 412, 'categories' => 6, 'column' => 1, 'alone' => 1],
                    ['terms' => ['work bag', 'travel bag', 'everyday bag']] + $groups
                ),
                [
                    'title' => 'Group the Bags panel by use',
                    'reason' => 'Visitors search for “work bag”, “travel bag” and “everyday bag” 412 times in 30 days,'
                        . ' and no category is called that. Three headings over the same six categories would answer'
                        . ' those words.',
                    'steps' => [
                        ['icon' => 'edit', 'text' => 'The first column of Bags becomes three short lists: Everyday'
                            . ' (Totes, Crossbody bags, Belt bags), Work (Satchels, Backpacks) and Travel'
                            . ' (Weekenders).'],
                        ['icon' => 'info', 'text' => 'These are links of your own, so a seventh category would not'
                            . ' appear by itself any more.'],
                    ],
                    'note' => 'Arrives as a version of its own, so you can compare the two before deciding.',
                ],
            ],
            'a regrouping of one list among others, with no search behind it' => [
                ReviewTextFixture::row(
                    'regroup',
                    'regroup',
                    ['item' => 'Bags', 'way' => 'by use'],
                    ['searches' => 0, 'categories' => 6, 'column' => 1, 'alone' => 0],
                    ['terms' => []] + $groups
                ),
                [
                    'reason' => 'Three headings over the same six categories, in place of one list.',
                    'steps' => [
                        ['icon' => 'edit', 'text' => 'The category list in the first column of Bags becomes three short'
                            . ' lists: Everyday (Totes, Crossbody bags, Belt bags), Work (Satchels, Backpacks) and'
                            . ' Travel (Weekenders).'],
                        ['icon' => 'info', 'text' => 'These are links of your own, so a seventh category would not'
                            . ' appear by itself any more.'],
                    ],
                ],
            ],
            'a first draft' => [
                ReviewTextFixture::row(
                    'starter',
                    'starter',
                    [],
                    ['searches' => 34, 'categories' => 6],
                    ['terms' => ['work bag']] + $groups
                ),
                [
                    'title' => 'A first draft of the menu',
                    'reason' => 'Visitors search for “work bag” 34 times in 30 days. Three items hold six of your'
                        . ' categories.',
                    'steps' => [
                        ['icon' => 'edit', 'text' => 'The list of all categories becomes three items: Everyday (Totes,'
                            . ' Crossbody bags, Belt bags), Work (Satchels, Backpacks) and Travel (Weekenders).'],
                        ['icon' => 'info', 'text' => 'These are links of your own, so a new category would not appear'
                            . ' by itself.'],
                    ],
                ],
            ],
        ];
    }

    /**
     * @param Pending $row
     * @param array<string,mixed> $said
     */
    #[DataProvider('suggestions')]
    public function testASuggestionSaysWhatItRestsOnAndWhatItWouldChange(array $row, array $said): void
    {
        $item = ReviewTextFixture::text($this->reader('en_US'))->item($row, 'Polski');
        self::assertSame($said, array_intersect_key($item, $said));
    }

    public function testNumbersAndLanguagesAreWrittenAsTheReaderWritesThem(): void
    {
        $text = ReviewTextFixture::text($this->reader('uk_UA'));
        $moved = $text->item(
            ReviewTextFixture::row('clicks', 'move', ['item' => 'Журнал', 'into' => 'Про нас'], [], [], 212, 48630),
            ''
        );
        self::assertSame("212 of 48\u{a0}630 clicks in 30 days: 0,4%.", $moved['reason']);
        $translated = ReviewTextFixture::row(
            'translation',
            'translation',
            ['place' => 'bar', 'item' => '', 'language' => 'en_US'],
            ['draft' => 0, 'shown' => 1]
        );
        self::assertSame('англійська', $text->item($translated, '')['labels']['current'] ?? null);
    }

    public function testAColumnHasItsPlainNumberInALanguageWhoseOrdinalsAreNotKnown(): void
    {
        $row = ReviewTextFixture::row(
            'panel',
            'add',
            ['term' => 'pasek', 'category' => 'Paski', 'item' => 'Torby', 'home' => 'Akcesoria',
                'path' => 'Akcesoria › Paski', 'heading' => 'Pielęgnacja'],
            ['category' => 21, 'share' => 71, 'distance' => 3, 'column' => 2],
            [],
            184
        );
        self::assertSame(
            'A link to Akcesoria › Paski is added under “Pielęgnacja”, in column 2 of Torby.',
            ReviewTextFixture::text($this->reader('pl_PL'))->item($row, '')['steps'][0]['text'] ?? null
        );
    }

    private function reader(string $locale): ResolverInterface
    {
        $reader = $this->createStub(ResolverInterface::class);
        $reader->method('getLocale')->willReturn($locale);

        return $reader;
    }
}
