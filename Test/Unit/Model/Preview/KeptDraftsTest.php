<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Preview;

use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Preview\KeptDrafts;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ApplicationCacheFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\DraftContentFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\PlacementFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as T;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\StorefrontPreview\Model\Draft\KeptDrafts as KeptTexts;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A draft on the editor's screen is kept for the preview for fifteen minutes under a token, and read back only for
 * the menu it was kept for
 *
 * What is kept is the draft's stored form, JSON, and it is read again through the engine's own parser and Design
 * reader each time, so an entry that no longer reads answers nothing rather than something nobody checked. A keep
 * that names the token it replaces removes that token when it was kept for the same menu, so a person typing holds
 * one entry rather than one for every pause; a token of another menu is left alone.
 */
class KeptDraftsTest extends TestCase
{
    private const MENU = 7;
    private const OTHER_MENU = 8;
    private const FIFTEEN_MINUTES = 900;
    private const ACCENT = ['hl' => '#7a4b1f'];

    /**
     * @var ApplicationCacheFake
     */
    private ApplicationCacheFake $cache;

    protected function setUp(): void
    {
        $this->cache = new ApplicationCacheFake();
    }

    /**
     * @return array<string, array{array{place: string, storeIds: list<int>}|null}>
     */
    public static function placements(): array
    {
        return [
            'a draft with its placement' => [['place' => MenuInterface::PLACE_HEADER, 'storeIds' => [1, 2]]],
            'a draft that leaves the placement as it is' => [null],
        ];
    }

    /**
     * @param array{place: string, storeIds: list<int>}|null $placement
     */
    #[DataProvider('placements')]
    public function testAKeptDraftReadsBackAsItWasKept(?array $placement): void
    {
        $drafts = $this->drafts();
        $printed = $this->tree('Bags');

        $token = $drafts->keep(self::MENU, $this->draft('Bags', $placement));

        self::assertSame(
            ['tree' => $printed, 'design' => $this->design(), 'placement' => $placement],
            $this->shown($drafts->contentOf($token, self::MENU))
        );
    }

    public function testAKeptDraftIsReadOnlyForTheMenuItWasKeptFor(): void
    {
        $drafts = $this->drafts();

        $token = $drafts->keep(self::MENU, $this->draft('Bags'));

        self::assertSame(
            [null, $this->tree('Bags')],
            [
                $drafts->contentOf($token, self::OTHER_MENU),
                $this->shown($drafts->contentOf($token, self::MENU))['tree'] ?? null,
            ]
        );
    }

    public function testAKeptDraftIsReadForFifteenMinutesAndNotAfter(): void
    {
        $drafts = $this->drafts();
        $token = $drafts->keep(self::MENU, $this->draft('Bags'));

        $this->cache->passes(self::FIFTEEN_MINUTES);
        $lastMoment = $drafts->contentOf($token, self::MENU);
        $this->cache->passes(1);

        self::assertSame(
            [$this->tree('Bags'), null],
            [$this->shown($lastMoment)['tree'] ?? null, $drafts->contentOf($token, self::MENU)]
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignTokens(): array
    {
        return [
            'a token nobody was handed' => [str_repeat('0f', 32)],
            'a text that is no token, which the cache would refuse as an id' => ['../../MENU_7'],
        ];
    }

    #[DataProvider('foreignTokens')]
    public function testATokenKeepNeverHandedOutReadsNothing(string $token): void
    {
        $drafts = $this->drafts();
        $drafts->keep(self::MENU, $this->draft('Bags'));

        self::assertNull($drafts->contentOf($token, self::MENU));
    }

    public function testAKeepReplacingATokenOfTheSameMenuRemovesItAndHoldsOneEntry(): void
    {
        $drafts = $this->drafts();
        $first = $drafts->keep(self::MENU, $this->draft('Bags'));

        $second = $drafts->keep(self::MENU, $this->draft('Luggage'), $first);

        self::assertSame(
            [null, $this->tree('Luggage'), 1],
            [
                $drafts->contentOf($first, self::MENU),
                $this->shown($drafts->contentOf($second, self::MENU))['tree'] ?? null,
                count($this->cache->entries()),
            ]
        );
    }

    public function testAFailedReplacementReportsFailureAndKeepsTheLastReadableDraft(): void
    {
        $drafts = $this->drafts();
        $first = $drafts->keep(self::MENU, $this->draft('Bags'));
        $this->cache->acceptWrites = false;

        try {
            $drafts->keep(self::MENU, $this->draft('Luggage'), $first);
        } catch (\RuntimeException) {
            self::assertSame(
                $this->tree('Bags'),
                $this->shown($drafts->contentOf($first, self::MENU))['tree'] ?? null
            );
            return;
        }
        self::fail('A failed write returned an unusable replacement.');
    }

    public function testAFailedRemovalAllowsReplacementOnlyWhenThePreviousDraftIsGone(): void
    {
        $drafts = $this->drafts();
        $first = $drafts->keep(self::MENU, $this->draft('Bags'));

        $this->cache->failNextRemoval(entryDisappears: true);
        $second = $drafts->keep(self::MENU, $this->draft('Luggage'), $first);
        self::assertNull($drafts->contentOf($first, self::MENU));
        self::assertSame($this->tree('Luggage'), $this->shown($drafts->contentOf($second, self::MENU))['tree'] ?? null);

        $this->cache->failNextRemoval(entryDisappears: false);
        try {
            $drafts->keep(self::MENU, $this->draft('Rucksacks'), $second);
        } catch (\RuntimeException) {
            self::assertCount(1, $this->cache->entries());
            self::assertSame(
                $this->tree('Luggage'),
                $this->shown($drafts->contentOf($second, self::MENU))['tree'] ?? null
            );
            return;
        }
        self::fail('Replacement succeeded while the previous draft was still live.');
    }

    public function testAKeepReplacingATokenOfAnotherMenuRemovesNothing(): void
    {
        $drafts = $this->drafts();
        $other = $drafts->keep(self::OTHER_MENU, $this->draft('Bags'));

        $drafts->keep(self::MENU, $this->draft('Luggage'), $other);

        self::assertSame(
            $this->tree('Bags'),
            $this->shown($drafts->contentOf($other, self::OTHER_MENU))['tree'] ?? null
        );
    }

    public function testTheKeptEntryIsJsonWhoseTreeIsParsedAgainWhenRead(): void
    {
        $drafts = $this->drafts();
        $token = $drafts->keep(self::MENU, $this->draft('Bags'));
        [$identifier, $stored] = $this->onlyEntry();
        $kept = json_decode($stored, true);
        self::assertIsArray($kept, 'the kept draft is stored as JSON: ' . $stored);
        self::assertSame($this->tree('Bags'), $kept['tree'] ?? null, $stored);

        $kept['tree'] = $this->tree('Rucksacks');
        $this->overwrite($identifier, (string) json_encode($kept));

        self::assertSame(
            $this->tree('Rucksacks'),
            $this->shown($drafts->contentOf($token, self::MENU))['tree'] ?? null
        );
    }

    /**
     * @return array<string, array{\Closure(array<array-key, mixed>, string): string}>
     */
    public static function unreadableEntries(): array
    {
        return [
            'an entry that is no JSON, such as a serialized PHP object' => [
                static fn (array $kept, string $stored): string => 'O:8:"stdClass":0:{}',
            ],
            'JSON of another shape' => [
                static fn (array $kept, string $stored): string => (string) json_encode(['menu' => self::MENU]),
            ],
            'a tree the parser refuses' => [
                static fn (array $kept, string $stored): string => (string) json_encode(
                    ['tree' => T::menu([T::item('i_a', ['zz' => 1])])] + $kept
                ),
            ],
            'a Design the reader refuses' => [
                static fn (array $kept, string $stored): string => (string) json_encode(
                    ['design' => ['hl' => 'red']] + $kept
                ),
            ],
        ];
    }

    /**
     * @param \Closure(array<array-key, mixed>, string): string $tamper
     */
    #[DataProvider('unreadableEntries')]
    public function testAKeptEntryThatNoLongerReadsAnswersNothing(\Closure $tamper): void
    {
        $drafts = $this->drafts();
        $token = $drafts->keep(self::MENU, $this->draft('Bags'));
        [$identifier, $stored] = $this->onlyEntry();
        $kept = json_decode($stored, true);
        self::assertIsArray($kept, $stored);

        $this->overwrite($identifier, $tamper($kept, $stored));

        self::assertNull($drafts->contentOf($token, self::MENU));
    }

    /**
     * The kept drafts over the in-memory cache, the engine's own parser and Design reader
     *
     * @return KeptDrafts
     */
    private function drafts(): KeptDrafts
    {
        return new KeptDrafts(
            new KeptTexts($this->cache, new Json(), new Random()),
            new Json(),
            T::parser(),
            new MenuDesignReader(new MenuFactoryFake()),
            new PlacementFactoryFake(),
            new DraftContentFactoryFake()
        );
    }

    /**
     * A draft whose bar holds one item of a title, in the accent of the Design
     *
     * @param string $title
     * @param array{place: string, storeIds: list<int>}|null $placement
     * @return DraftContentInterface
     */
    private function draft(
        string $title,
        ?array $placement = ['place' => MenuInterface::PLACE_HEADER, 'storeIds' => [1]]
    ): DraftContentInterface {
        return (new DraftContentFactoryFake())->create(
            T::parser()->parse($this->tree($title)),
            (new MenuDesignReader(new MenuFactoryFake()))->read(self::ACCENT),
            $placement === null ? null : (new PlacementFactoryFake())->create($placement['place'], $placement['storeIds'])
        );
    }

    /**
     * The printed tree of a bar of one item of a title
     *
     * @param string $title
     * @return string
     */
    private function tree(string $title): string
    {
        return T::parser()->print(T::parser()->parse(T::menu([T::item('i_a', ['t' => ['*' => $title]])])));
    }

    /**
     * The stored form of the Design every draft of the test holds
     *
     * @return array<array-key, mixed>
     */
    private function design(): array
    {
        return (new MenuDesignReader(new MenuFactoryFake()))->read(self::ACCENT)->toArray();
    }

    /**
     * What a read-back draft holds, in the forms the engine stores
     *
     * @param DraftContentInterface|null $draft
     * @return array{tree: string, design: array<array-key, mixed>, placement: array{place: string,
     *     storeIds: list<int>}|null}|null
     */
    private function shown(?DraftContentInterface $draft): ?array
    {
        if ($draft === null) {
            return null;
        }
        $placement = $draft->getPlacement();

        return [
            'tree' => T::parser()->print($draft->getTree()),
            'design' => $draft->getDesign()->toArray(),
            'placement' => $placement === null
                ? null
                : ['place' => $placement->getPlace(), 'storeIds' => $placement->getStoreIds()],
        ];
    }

    /**
     * The id of the one entry the cache holds, and the text the menu keeps in it
     *
     * @return array{string, string}
     */
    private function onlyEntry(): array
    {
        $entries = $this->cache->entries();
        self::assertCount(1, $entries);
        $entry = json_decode((string) reset($entries), true);
        self::assertIsArray($entry);
        self::assertIsString($entry['text'] ?? null);

        return [(string) array_key_first($entries), $entry['text']];
    }

    /**
     * Put another text into an entry, which stays the entry of the same menu
     */
    private function overwrite(string $identifier, string $text): void
    {
        $entry = json_decode((string) ($this->cache->entries()[$identifier] ?? ''), true);
        self::assertIsArray($entry);

        $this->cache->overwrite($identifier, (string) json_encode(['text' => $text] + $entry));
    }
}
