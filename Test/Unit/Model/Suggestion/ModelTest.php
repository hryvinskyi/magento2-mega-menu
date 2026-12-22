<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Menu\Seed\CatalogueSeed;
use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;
use Hryvinskyi\MegaMenu\Model\Suggestion\ModelProposals;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartPlaces;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartTitles;
use Hryvinskyi\MegaMenu\Model\Suggestion\Wording;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\EvidenceFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StructureFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ModelTest extends TestCase
{
    public function testOnlyPermittedShorterOrMissingWordingIsOfferedAndAnEditChangesOneView(): void
    {
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            TreeFixture::item('first', ['t' => ['*' => 'Travel kits', 'de' => 'Reisen']]),
            TreeFixture::item('second', ['t' => ['*' => 'Bags']]),
        ]));
        $context = [
            'initial' => false, 'locale' => 'pl_PL', 'translate' => true, 'wording' => true,
            'categories' => [], 'panels' => [], 'titles' => [
                ['key' => 'first', 'text' => 'Travel kits', 'translate' => false, 'clicks' => 1],
                ['key' => 'second', 'text' => 'Bags', 'translate' => true, 'clicks' => 0],
            ],
        ];
        $wording = new Wording(new PartPlaces(), new PartTitles(new ShownTitle()));
        $provider = new ModelProposals(['title' => $wording, 'translation' => $wording]);
        $facts = EvidenceFixture::of([], [], [], ['default' => 'en_US', 'pl' => 'pl_PL'], 'pl');
        $short = ['action' => 'title', 'target' => 'first', 'text' => 'Kits', 'groups' => []];
        $translation = ['action' => 'translation', 'target' => 'second', 'text' => 'Torby', 'groups' => []];
        $rows = $provider->build($context, [$short, $translation], $tree, $tree, $facts);
        $apply = new Candidates(TreeFixture::parser(), TreeFixture::changes());
        $changed = $apply->apply($tree, [$rows[0]], 'pl', '  Trip  ');
        self::assertSame(
            ['*' => 'Travel kits', 'de' => 'Reisen', 'pl' => 'Trip'],
            $changed->find('first')?->getValues()->texts('t')
        );
        self::assertSame('Torby', $apply->apply($tree, [$rows[1]], 'pl', null)
            ->find('second')?->getValues()->texts('t')['pl'] ?? null);
        foreach ([
            ['text' => 'A much longer title'] + $short,
            ['target' => 'absent'] + $short,
            ['target' => 'first'] + $translation,
            ['text' => '<b>'] + $translation,
        ] as $invalid) {
            self::assertSame([], $provider->build($context, [$invalid], $tree, $tree, $facts));
        }
        self::assertSame([], $provider->build(
            ['wording' => false, 'translate' => false] + $context,
            [$short, $translation],
            $tree,
            $tree,
            $facts
        ));
    }

    public function testStarterIsLimitedToSuppliedCategoriesAndRegroupMustPreserveTheEntirePanelSet(): void
    {
        $tree = (new CatalogueSeed(TreeFixture::parser()))->seed($this->createStub(NewMenuInterface::class));
        $structure = StructureFixture::structure();
        $provider = new ModelProposals(['starter' => $structure, 'regroup' => $structure]);
        $facts = EvidenceFixture::of([
            EvidenceFixture::category(4, 2, 'Shoes'), EvidenceFixture::category(5, 2, 'Bags'),
        ]);
        $context = [
            'initial' => true, 'locale' => 'en_US', 'translate' => false, 'wording' => true,
            'categories' => [
                ['id' => 4, 'name' => 'Shoes', 'products' => 1, 'searches' => 0],
                ['id' => 5, 'name' => 'Bags', 'products' => 7, 'searches' => 0],
            ], 'panels' => [['key' => 'panel', 'categories' => [4, 5]]], 'titles' => [],
        ];
        $proposal = ['action' => 'starter', 'target' => '', 'text' => 'By use',
            'groups' => [['title' => 'Everyday', 'categories' => [4]], ['title' => 'Travel', 'categories' => [5]]]];
        $rows = $provider->build($context, [$proposal], $tree, $tree, $facts);
        $apply = new Candidates(TreeFixture::parser(), TreeFixture::changes());
        $result = $apply->apply($tree, $rows, 'en', null);
        self::assertSame('drop', $result->getParts()[0]->getValues()->text('sub'));
        self::assertSame(4, $result->getParts()[0]->getChildren()[0]->getValues()->child('link')->number('id'));
        foreach ([[4, 4], [5], [6], []] as $ids) {
            $refused = $proposal;
            $refused['groups'][0]['categories'] = $ids;
            self::assertSame([], $provider->build($context, [$refused], $tree, $tree, $facts));
        }
        $one = ['groups' => [$proposal['groups'][0]]] + $proposal;
        self::assertSame([], $provider->build($context, [$one], $tree, $tree, $facts));
        $context['initial'] = false;
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            TreeFixture::item('bar', ['sub' => 'mega', 't' => ['*' => 'Goods'], 'kids' => [
                ['id' => 'column', 'k' => 'col', 'w' => 12, 'kids' => [
                    ['id' => 'panel', 'k' => 'cats', 'root' => ['k' => 'root']],
                ]],
            ]]),
        ]));
        $proposal['action'] = 'regroup';
        $proposal['target'] = 'panel';
        $rows = $provider->build($context, [$proposal], $tree, $tree, $facts);
        $changed = $apply->apply($tree, $rows, 'en', null);
        $lists = $changed->find('column')?->getChildren() ?? [];
        self::assertSame([4, 5], array_map(
            static fn ($list): int => $list->getChildren()[0]->getValues()->child('link')->number('id'),
            $lists
        ));
        array_pop($proposal['groups']);
        self::assertSame([], $provider->build($context, [$proposal], $tree, $tree, $facts));
    }

    public function testARegroupingRestsOnTheSearchesThatNoCategoryIsCalled(): void
    {
        $list = ['id' => 'list', 'k' => 'cats', 'root' => ['k' => 'cat', 'id' => 9]];
        $tree = TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'bags', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 9], 'sub' => 'mega', 'kids' => [
                ['id' => 'one', 'k' => 'col', 'w' => 6, 'kids' => [['id' => 'top', 'k' => 'links', 'kids' => []]]],
                ['id' => 'two', 'k' => 'col', 'w' => 6, 'kids' => [$list]],
            ]],
        ]));
        $structure = StructureFixture::structure();
        $row = $structure->build(
            [
                'initial' => false, 'locale' => 'en_US', 'translate' => false, 'wording' => true,
                'categories' => [
                    ['id' => 4, 'name' => 'Totes', 'products' => 1, 'searches' => 0],
                    ['id' => 5, 'name' => 'Satchels', 'products' => 7, 'searches' => 0],
                    ['id' => 6, 'name' => 'Backpacks', 'products' => 7, 'searches' => 0],
                ],
                'panels' => [['key' => 'list', 'categories' => [4, 5, 6]]], 'titles' => [],
                'terms' => [
                    ['id' => 1, 'text' => 'work bag', 'searches' => 300, 'named' => false],
                    ['id' => 2, 'text' => 'totes', 'searches' => 200, 'named' => true],
                    ['id' => 3, 'text' => 'travel bag', 'searches' => 112, 'named' => false],
                ],
            ],
            [
                'action' => 'regroup', 'target' => 'list', 'text' => 'by use', 'terms' => [3, 2, 1, 3, 8],
                'groups' => [
                    ['title' => 'Everyday', 'categories' => [4]], ['title' => 'Work', 'categories' => [5, 6]],
                ],
            ],
            $tree,
            $tree,
            EvidenceFixture::of([EvidenceFixture::category(9, 2, 'Bags')])
        );
        self::assertSame(['regroup', 'Bags by use'], [$row['reasonKey'] ?? '', $row['item']['proposed'] ?? '']);
        self::assertSame([
            'texts' => ['item' => 'Bags', 'way' => 'by use'],
            'numbers' => ['searches' => 412, 'categories' => 3, 'column' => 2, 'alone' => 1],
            'lists' => [
                'terms' => ['work bag', 'travel bag'],
                'titles' => ['Everyday', 'Work'],
                'members' => ['Totes', 'Satchels, Backpacks'],
            ],
        ], $row['facts'] ?? []);
    }

    /** @return array<string,array{string,string,string,array<string,string>,array<string,int>}> */
    public static function wordings(): array
    {
        return [
            'the longest title of the bar, which is a category\'s name' => [
                'title', 'gifts', 'Gutscheine', ['place' => 'bar', 'item' => ''],
                ['letters' => 18, 'longest' => 1, 'linked' => 1],
            ],
            'a typed heading inside a panel' => [
                'title', 'style', 'Fason', ['place' => 'heading', 'item' => 'Bags'],
                ['letters' => 7, 'longest' => 0, 'linked' => 0],
            ],
            'a link only the draft has' => [
                'translation', 'new', 'Nowe', ['place' => 'link', 'item' => 'Bags', 'language' => 'en_US'],
                ['draft' => 1, 'shown' => 1],
            ],
            'a title typed for another store view only' => [
                'translation', 'trade', 'Firma', ['place' => 'bar', 'item' => '', 'language' => 'de_DE'],
                ['draft' => 0, 'shown' => 0],
            ],
        ];
    }

    /**
     * @param 'title'|'translation' $action
     * @param array<string,string> $texts
     * @param array<string,int> $numbers
     */
    #[DataProvider('wordings')]
    public function testAWordingSaysWhereItsTitleStands(
        string $action,
        string $target,
        string $text,
        array $texts,
        array $numbers
    ): void {
        $link = ['k' => 'link', 'link' => ['k' => 'url', 'u' => '/new']];
        $menu = static fn (array $links): TreeInterface => TreeFixture::parser()->parse(TreeFixture::menu([
            ['id' => 'gifts', 'k' => 'item', 'link' => ['k' => 'cat', 'id' => 7]],
            TreeFixture::item('trade', ['t' => ['de' => 'Handel']]),
            TreeFixture::item('bags', ['t' => ['*' => 'Bags'], 'sub' => 'mega', 'kids' => [
                ['id' => 'one', 'k' => 'col', 'w' => 12, 'kids' => [
                    ['id' => 'style', 'k' => 'links', 't' => ['*' => 'By style'], 'kids' => $links],
                ]],
            ]]),
        ]));
        $sources = [
            ['key' => 'gifts', 'text' => 'Geschenkgutscheine', 'translate' => false, 'clicks' => 0],
            ['key' => 'style', 'text' => 'By style', 'translate' => false, 'clicks' => 0],
            ['key' => 'new', 'text' => 'New', 'translate' => true, 'clicks' => 0, 'language' => 'en_US',
                'shown' => true],
            ['key' => 'trade', 'text' => 'Handel', 'translate' => true, 'clicks' => 0, 'language' => 'de_DE',
                'shown' => false],
        ];
        $row = (new Wording(new PartPlaces(), new PartTitles(new ShownTitle())))->build(
            [
                'initial' => false, 'locale' => 'pl_PL', 'translate' => true, 'wording' => true,
                'categories' => [], 'panels' => [], 'titles' => $sources,
            ],
            ['action' => $action, 'target' => $target, 'text' => $text, 'groups' => []],
            $menu([['id' => 'new', 't' => ['*' => 'New']] + $link]),
            $menu([]),
            EvidenceFixture::of(
                [EvidenceFixture::category(7, 2, 'Geschenkgutscheine')],
                [],
                [],
                ['default' => 'en_US', 'pl' => 'pl_PL', 'de' => 'de_DE'],
                'pl'
            )
        );
        self::assertSame(['texts' => $texts, 'numbers' => $numbers, 'lists' => []], $row['facts'] ?? null);
    }
}
