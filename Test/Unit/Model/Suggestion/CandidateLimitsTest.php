<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Context;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ShopFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use PHPUnit\Framework\TestCase;

class CandidateLimitsTest extends TestCase
{
    public function testTheNextQuietLeafCanBeMovedAfterTheQuietestIsAnswered(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'blog', 'k' => 'item', 't' => ['*' => 'Journal'], 'link' => ['k' => 'url', 'u' => '/news']],
            ['id' => 'help', 'k' => 'item', 't' => ['*' => 'Support'], 'link' => ['k' => 'url', 'u' => '/help']],
            TreeFixture::item('info', ['sub' => 'drop', 't' => ['*' => 'Info'], 'kids' => []]),
        ]));
        $hits = ['info' => 99, 'blog' => 0, 'help' => 1];
        $first = ShopFixture::propose($tree, [], $hits)[0]['item']['id'];
        $next = ShopFixture::propose($tree, [], $hits, static fn (string $id): bool => $id !== $first);
        self::assertSame(['help'], array_column(array_column($next, 'item'), 'target'));
    }

    public function testAnsweredTitlesAndPanelsDoNotOccupyTheBoundedModelInput(): void
    {
        $blocks = [];
        $members = [];
        for ($i = 1; $i <= 11; $i++) {
            $blocks[] = ['id' => 'p' . $i, 'k' => 'cats', 'root' => ['k' => 'root']];
            $members['p' . $i] = [4, 5];
        }
        $base = TreeFixture::parser()->parse(TreeFixture::menu([
            TreeFixture::item('bar', ['sub' => 'mega', 'kids' => [
                ['id' => 'column', 'k' => 'col', 'w' => 12, 'kids' => $blocks],
            ]]),
        ]));
        $kids = [];
        for ($i = 1; $i <= 101; $i++) {
            $kids[] = TreeFixture::item('n' . $i, ['t' => ['*' => 'Title ' . $i]]);
        }
        $draft = TreeFixture::parser()->parse(TreeFixture::menu($kids));
        $facts = EvidenceFixture::of([
            EvidenceFixture::category(4, 2, 'Bags'),
            EvidenceFixture::category(5, 2, 'Belts'),
        ]);
        $answered = [hash('sha256', 'title:n1'), hash('sha256', 'regroup:p1')];
        $input = (new Context())->build(
            $draft,
            $base,
            $facts,
            false,
            false,
            true,
            static fn (string $id): bool => !in_array($id, $answered, true),
            $members
        );
        self::assertSame(['n2', 'n101', 'p2', 'p11'], [
            $input['titles'][0]['key'], $input['titles'][99]['key'],
            $input['panels'][0]['key'], $input['panels'][9]['key'],
        ]);
    }
}
