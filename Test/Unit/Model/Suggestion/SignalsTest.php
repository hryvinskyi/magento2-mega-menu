<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Context;
use Hryvinskyi\MegaMenu\Model\Suggestion\ProviderPool;
use Hryvinskyi\MegaMenu\Model\Suggestion\Settings;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Magento\Framework\App\Config\ScopeConfigInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SignalsTest extends TestCase
{
    public function testTheWindowIncludesBothLocalCalendarDaysAcrossTheSpringClockChange(): void
    {
        $context = new Context();
        self::assertSame(
            ['2026-03-01', '2026-03-30'],
            $context->window(new \DateTimeImmutable('2026-03-30 00:01 Europe/Warsaw'))
        );
        self::assertSame(
            ['2026-02-28', '2026-03-29'],
            $context->window(new \DateTimeImmutable('2026-03-29 16:01 America/New_York'))
        );
    }

    public function testOnlyLabelsAndAggregateFactsCrossTheProviderBoundary(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'news', 'k' => 'item', 'link' => ['k' => 'url', 'u' => '/hidden'], 't' => ['*' => 'News']],
            ['id' => 'contact', 'k' => 'item', 'link' => ['k' => 'none'], 't' => ['*' => 'name@example.org']],
        ]));
        $facts = EvidenceFixture::of(
            [EvidenceFixture::category(4, 2, 'Bags', 40, 'bag', [9 => 40])],
            ['news' => 3],
            [
                ['term' => 'bag', 'searches' => 40, 'category' => 4],
                ['term' => 'password: secret', 'searches' => 30, 'category' => 0],
                ['term' => 'work bag', 'searches' => 20, 'category' => 0],
            ],
            ['default' => 'en_US', 'pl' => 'pl_PL'],
            'pl'
        );
        $context = (new Context())->build($tree, $tree, $facts, false, true, true);
        self::assertSame([[
            'key' => 'news', 'text' => 'News', 'translate' => true, 'clicks' => 3, 'language' => 'en_US',
            'shown' => true,
        ]], $context['titles']);
        self::assertSame([['id' => 4, 'name' => 'Bags', 'products' => 3, 'searches' => 40]], $context['categories']);
        self::assertSame([
            ['id' => 1, 'text' => 'bag', 'searches' => 40, 'named' => true],
            ['id' => 2, 'text' => 'work bag', 'searches' => 20, 'named' => false],
        ], $context['terms'] ?? null);
        self::assertStringNotContainsString('hidden', (string)json_encode($context));
    }

    /** @return array<string,array{array<string,string>,array<string,mixed>,array{string,string,bool}|null}> */
    public static function untranslated(): array
    {
        $none = ['k' => 'none'];

        return [
            'the title for every store view' => [['*' => 'News', 'de' => 'Neues'], $none, ['News', 'en_US', true]],
            'a title typed for another store view only' => [['de' => 'Neues'], $none, ['Neues', 'de_DE', false]],
            'the category answers for it, in the right language' => [['de' => 'Taschen'], ['k' => 'cat', 'id' => 4],
                null],
            'the page answers for it' => [['de' => 'Neues'], ['k' => 'cms', 'id' => 'news'], null],
            'typed already' => [['*' => 'News', 'pl' => 'Nowe'], $none, null],
            'typed in the same language elsewhere' => [['pl_shop' => 'Nowe'], $none, null],
        ];
    }

    /**
     * @param array<string,string> $typed
     * @param array<string,mixed> $link
     * @param array{string,string,bool}|null $source
     */
    #[DataProvider('untranslated')]
    public function testATitleTypedInAnyStoreViewIsWhatATranslationIsMadeFrom(
        array $typed,
        array $link,
        ?array $source
    ): void {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'news', 'k' => 'item', 'link' => $link, 't' => $typed],
        ]));
        $facts = EvidenceFixture::of(
            [EvidenceFixture::category(4, 2, 'Torby')],
            [],
            [],
            ['default' => 'en_US', 'pl' => 'pl_PL', 'pl_shop' => 'pl_PL', 'de' => 'de_DE'],
            'pl'
        );
        $titles = (new Context())->build($tree, $tree, $facts, false, true, false)['titles'];
        self::assertSame($source === null ? [] : [$source], array_map(
            static fn (array $title): array => [$title['text'], $title['language'] ?? '', $title['shown'] ?? null],
            $titles
        ));
    }

    public function testAFirstDraftIsAskedForWithTheClicksOfTheMenuVisitorsUseNow(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([]));
        $facts = ['clicked' => [
            ['title' => 'Bags', 'clicks' => 80], ['title' => 'call 5551234567', 'clicks' => 9],
        ]] + EvidenceFixture::of();
        self::assertSame(
            [['title' => 'Bags', 'clicks' => 80]],
            (new Context())->build($tree, $tree, $facts, true, false, true)['clicked'] ?? null
        );
    }

    public function testAnUnavailableProviderDoesNotBlockTheFirstAvailableOneAndNeverDisablesRequests(): void
    {
        $off = $this->createStub(ProviderInterface::class);
        $on = $this->createStub(ProviderInterface::class);
        $status = ['available' => false, 'model' => '', 'budget' => '', 'spent' => ''];
        $off->method('status')->willReturn($status);
        $on->method('status')->willReturn(['available' => true] + $status);
        $pool = new ProviderPool([$off, $on]);
        self::assertSame($on, $pool->available());
        $config = $this->createStub(ScopeConfigInterface::class);
        $config->method('getValue')->willReturn('never');
        $config->method('isSetFlag')->willReturn(true);
        self::assertFalse((new Settings($config))->enabled());
    }
}
