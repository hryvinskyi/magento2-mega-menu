<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Menu\CopiedTree;
use Hryvinskyi\MegaMenu\Model\Menu\FreeCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Transfer\Choice\KeepAddressChoice;
use Hryvinskyi\MegaMenu\Model\Transfer\Choice\LeaveOutChoice;
use Hryvinskyi\MegaMenu\Model\Transfer\Choice\MissingLinkChoices;
use Hryvinskyi\MegaMenu\Model\Transfer\KeptAddress;
use Hryvinskyi\MegaMenu\Model\Transfer\MenuExport;
use Hryvinskyi\MegaMenu\Model\Transfer\MenuImport;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\CampaignPositions;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\ExportFileReader;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\ExportReading;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\ImportedTree;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\LinkPlace;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\PartNeeds;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\ReferenceSurvey;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\TreeParser;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;

/**
 * The export and the import of menus over the small shop of the reference kinds, with the menu and version tables
 * held in memory
 *
 * The shop has category `women/bags` (id 12, served at `/women/bags.html`) and the page `contact`; the page `imprint`
 * exists in another store view. Its default store view's links start from the address given.
 */
class TransferFixture
{
    /**
     * @var MenuStoreFake
     */
    public readonly MenuStoreFake $menus;

    /**
     * @var VersionStoreFake
     */
    public readonly VersionStoreFake $versions;

    /**
     * @var TransactionFake
     */
    public readonly TransactionFake $transaction;

    /**
     * @var TreeParser
     */
    private readonly TreeParser $parser;

    /**
     * @param list<BlockKindInterface> $blocks kinds of block beside `links`
     * @param list<MenuInterface> $menus menus the shop has
     * @param list<VersionInterface> $versions versions the shop has
     * @param string $shopUrl
     * @param CategoryReaderFake|null $categories the shop's categories; the small shop's when none
     */
    public function __construct(
        private readonly array $blocks = [],
        array $menus = [],
        array $versions = [],
        private readonly string $shopUrl = 'https://staging.example.com/de/',
        private readonly ?CategoryReaderFake $categories = null
    ) {
        $this->menus = new MenuStoreFake($menus);
        $this->versions = new VersionStoreFake($versions);
        $this->transaction = new TransactionFake();
        $this->parser = TreeFixture::parser($blocks);
    }

    public function import(): MenuImport
    {
        $kinds = ReferenceKindsFixture::kinds($this->categories);
        $reader = new ValuesReader(new TreeFactoryFake());
        $walk = new ReferenceWalk($kinds, $kinds, $reader);
        $needs = new PartNeeds(TreeFixture::blockKinds($this->blocks));

        return new MenuImport(
            new ExportReading(
                new ExportFileReader(new MenuCode(), new MenuName(), new MenuDesignReader(new MenuFactoryFake())),
                new ReferenceSurvey($walk, $kinds, new KeptAddress($kinds, $reader), $needs, new LinkPlace()),
                new ImportedTree($walk, $needs, $this->parser, new CampaignPositions()),
                new MissingLinkChoices([new LeaveOutChoice(), new KeepAddressChoice()], ['cms' => true]),
                new TransferFactoryFake()
            ),
            $this->menus,
            $this->versions,
            $this->menus,
            $this->transaction,
            new FreeCode(new MenuCode(), $this->menus),
            new MenuName(),
            $this->parser,
            new UtcClockFake(),
            new TransferFactoryFake()
        );
    }

    public function export(): MenuExport
    {
        $kinds = ReferenceKindsFixture::kinds();
        $clock = new UtcClockFake();

        return new MenuExport(
            $this->menus,
            new CopiedTree(
                $this->versions,
                new CurrentRegular($this->versions, new LiveVersionRule(), $clock),
                new DraftContentFactoryFake()
            ),
            $this->versions,
            $this->parser,
            new ReferenceWalk($kinds, $kinds, new ValuesReader(new TreeFactoryFake())),
            new StoreAddressFake($this->shopUrl),
            $clock
        );
    }

    /**
     * The top-level parts of the draft of each menu inserted, as stored
     *
     * @return list<mixed>
     */
    public function drafts(): array
    {
        return array_map(
            function (array $inserted): mixed {
                $draft = json_decode($this->parser->print($inserted['draft']), true);

                return is_array($draft) ? $draft['kids'] ?? null : null;
            },
            $this->menus->inserted
        );
    }

    /**
     * The text of an export file holding these menus
     *
     * @param list<array<string,mixed>> $menus
     * @return string
     */
    public static function file(array $menus): string
    {
        return TreeFixture::json([
            'mega_menu_export' => 1,
            'shop' => 'staging.example.com',
            'exported_at' => '2026-11-16 09:30:00',
            'menus' => $menus,
        ]);
    }

    /**
     * A menu of an export file whose regular tree holds these parts, with fields of its own
     *
     * @param list<array<string,mixed>> $kids
     * @param array<string,mixed> $fields
     * @return array<string, mixed>
     */
    public static function menu(array $kids, array $fields = []): array
    {
        return array_replace(
            [
                'code' => 'main-menu',
                'name' => 'Main menu',
                'place' => 'header',
                'design' => ['align' => 'left'],
                'regular' => ['v' => 1, 'kids' => $kids],
                'campaigns' => [],
            ],
            $fields
        );
    }
}
