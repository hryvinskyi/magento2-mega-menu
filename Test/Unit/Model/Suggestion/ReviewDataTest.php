<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewData;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReviewTextFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Magento\Framework\Locale\ResolverInterface;
use PHPUnit\Framework\TestCase;

class ReviewDataTest extends TestCase
{
    public function testAStoredSuggestionComesBackWholeAndOneThatCannotBeSaidIsLeftOut(): void
    {
        $whole = ReviewTextFixture::row(
            'regroup',
            'regroup',
            ['item' => 'Bags', 'way' => 'by use'],
            ['searches' => 412, 'categories' => 6, 'column' => 1, 'alone' => 1],
            ['terms' => ['work bag'], 'titles' => ['Work'], 'members' => ['Satchels']]
        );
        $partly = ReviewTextFixture::row('clicks', 'move', ['item' => 'Journal']);
        $older = $whole;
        unset($older['facts']);
        $unknown = ['reasonKey' => 'groups'] + $whole;
        $read = (new ReviewData(
            new RowValues(),
            ReviewTextFixture::text($this->createStub(ResolverInterface::class))
        ))->read(1, 1, ['pending' => TreeFixture::json([$older, $partly, $whole, $unknown])]);
        self::assertSame(
            [['regroup', $whole['facts']]],
            array_map(static fn (array $row): array => [$row['reasonKey'], $row['facts']], $read['pending'])
        );
    }
}
