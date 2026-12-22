<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Hryvinskyi\MegaMenu\Model\Check\Address\ShopPathAnswers;
use Hryvinskyi\MegaMenu\Model\Check\Address\TypedAddresses;
use Hryvinskyi\MegaMenu\Model\Check\LinkedAddresses;
use Hryvinskyi\MegaMenu\Model\Check\StoreSpread;
use Hryvinskyi\MegaMenu\Model\Reference\UnfinishedAddress;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressCheckingFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressCheckTableFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\ShopPathsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * An absolute http or https address is checked once a night: what the last check found is an error when the address
 * failed, a warning when it was never checked, and nothing when it answered; with the nightly check switched off,
 * every such address is a warning that it is not checked. A path of the shop is an error where the shop has nothing at
 * it, and is judged by the night's visit where only a visit can tell. An address nobody typed to its end is an error
 * whatever the night does. A mail or phone address is never checked.
 */
class LinkedAddressesTest extends TestCase
{
    private const DEAD = 'https://dead.example/';
    private const FINE = 'https://fine.example/';
    private const NEW = 'http://new.example/news';
    private const NOW = '2026-12-10 09:00:00';

    public function testWhatTheNightlyCheckFoundIsTheFindingOfEachAddress(): void
    {
        self::assertSame(
            [
                ['outside_address', 'error', 'a', null, [
                    'url' => self::DEAD,
                    'outcome' => 'dead',
                    'status' => 404,
                    'checkedAt' => '2026-12-09 03:10:12',
                ]],
                ['outside_address', 'warn', 'n', null, ['url' => self::NEW, 'outcome' => 'unchecked']],
            ],
            CheckFixture::rows($this->check(true)->findings(CheckFixture::subject($this->tree())))
        );
    }

    /**
     * @return array<string, array{AddressOutcome}>
     */
    public static function failures(): array
    {
        return [
            'no answer in time' => [AddressOutcome::Unreachable],
            'not requested' => [AddressOutcome::Refused],
        ];
    }

    #[DataProvider('failures')]
    public function testEveryOtherOutcomeThanAnAnswerIsAnError(AddressOutcome $outcome): void
    {
        $table = new AddressCheckTableFake();
        $table->record(self::DEAD, new AddressAnswer($outcome, null), '2026-12-09 03:10:14');
        self::assertSame(
            [['outside_address', 'error', 'a', null, [
                'url' => self::DEAD,
                'outcome' => $outcome->value,
                'status' => null,
                'checkedAt' => '2026-12-09 03:10:14',
            ]]],
            CheckFixture::rows($this->over($table)->findings(CheckFixture::subject([
                CheckFixture::part('a', 'item', ['link' => ['k' => 'url', 'u' => self::DEAD]]),
            ])))
        );
    }

    public function testWithTheNightlyCheckSwitchedOffEveryAddressIsNotChecked(): void
    {
        self::assertSame(
            [
                ['outside_address', 'warn', 'a', null, ['url' => self::DEAD, 'outcome' => 'off']],
                ['outside_address', 'warn', 'b', null, ['url' => self::FINE, 'outcome' => 'off']],
                ['outside_address', 'warn', 'n', null, ['url' => self::NEW, 'outcome' => 'off']],
            ],
            CheckFixture::rows($this->check(false)->findings(CheckFixture::subject($this->tree())))
        );
    }

    public function testAddressesThatAnsweredAndAddressesNeverCheckedAtNightSayOk(): void
    {
        $tree = [
            CheckFixture::part('b', 'item', ['link' => ['k' => 'url', 'u' => self::FINE]]),
            CheckFixture::part('p', 'item', ['link' => ['k' => 'url', 'u' => '/outlet']]),
        ];

        self::assertSame(
            [['outside_address', 'ok', null, null, []]],
            CheckFixture::rows($this->check(true)->findings(CheckFixture::subject($tree)))
        );
    }

    public function testAnAddressNobodyTypedToItsEndIsAnErrorEvenWithTheNightlyCheckOff(): void
    {
        $tree = [CheckFixture::part('i', 'item', ['link' => ['k' => 'url', 'u' => 'https://']])];

        self::assertSame(
            [['outside_address', 'error', 'i', null, ['url' => 'https://', 'outcome' => 'unfinished']]],
            CheckFixture::rows($this->check(false)->findings(CheckFixture::subject($tree)))
        );
    }

    public function testAPathTheShopHasNothingAtIsAnErrorInTheStoreViewsThatMissIt(): void
    {
        $missing = ['/outlet.html' => PathVerdict::Missing];
        $failed = ['url' => '/outlet.html', 'outcome' => 'dead', 'status' => 404, 'checkedAt' => self::NOW];
        $tree = [CheckFixture::part('p', 'item', ['link' => ['k' => 'url', 'u' => '/outlet.html']])];

        foreach ([[null, [1 => $missing, 2 => $missing]], [2, [2 => $missing]]] as [$storeId, $verdicts]) {
            self::assertSame(
                [['outside_address', 'error', 'p', $storeId, $failed]],
                CheckFixture::rows(
                    $this->over(new AddressCheckTableFake(), false, $verdicts)
                        ->findings(CheckFixture::subject($tree, [1, 2]))
                )
            );
        }
    }

    /**
     * @return array<string, array{AddressOutcome|null, bool, list<mixed>}> What the night found, whether it checks,
     *     and the finding
     */
    public static function visits(): array
    {
        $path = ['url' => '/guide.pdf'];

        return [
            'answered' => [AddressOutcome::Ok, true, ['ok', null, []]],
            'failed' => [
                AddressOutcome::Dead,
                true,
                ['error', 'p', $path + ['outcome' => 'dead', 'status' => 404, 'checkedAt' => '2026-12-10 03:10:00']],
            ],
            'not visited yet' => [null, true, ['warn', 'p', $path + ['outcome' => 'unchecked']]],
            'the server may not visit the shop' => [
                AddressOutcome::Refused,
                true,
                ['warn', 'p', $path + ['outcome' => 'unchecked']],
            ],
            'the night checks nothing' => [AddressOutcome::Dead, false, ['warn', 'p', $path + ['outcome' => 'off']]],
        ];
    }

    /**
     * @param AddressOutcome|null $outcome
     * @param bool $checking
     * @param list<mixed> $finding
     * @return void
     */
    #[DataProvider('visits')]
    public function testAPathOnlyAVisitCanJudgeIsJudgedByTheNight(
        ?AddressOutcome $outcome,
        bool $checking,
        array $finding
    ): void {
        $table = new AddressCheckTableFake();
        if ($outcome !== null) {
            $answer = new AddressAnswer($outcome, $outcome === AddressOutcome::Dead ? 404 : null);
            $table->record('https://shop.test/1/guide.pdf', $answer, '2026-12-10 03:10:00');
        }
        [$tone, $part, $facts] = $finding;

        self::assertSame(
            [['outside_address', $tone, $part, null, $facts]],
            CheckFixture::rows(
                $this->over($table, $checking, [1 => ['/guide.pdf' => PathVerdict::Undecided]])->findings(
                    CheckFixture::subject([
                        CheckFixture::part('p', 'item', ['link' => ['k' => 'url', 'u' => '/guide.pdf']]),
                    ])
                )
            )
        );
    }

    /**
     * Parts linking to a failed, an answering and a new address, to a path of the shop and to a mail address
     *
     * @return list<PartInterface>
     */
    private function tree(): array
    {
        return [
            CheckFixture::part('a', 'item', ['link' => ['k' => 'url', 'u' => self::DEAD]]),
            CheckFixture::part('p', 'item', ['link' => ['k' => 'url', 'u' => '/outlet']], [
                CheckFixture::part('c', 'col', [], [
                    CheckFixture::part('b', 'banner', ['link' => ['k' => 'url', 'u' => self::FINE]]),
                ]),
            ]),
            CheckFixture::part('m', 'item', ['link' => ['k' => 'url', 'u' => 'mailto:shop@example.com']]),
            CheckFixture::part('n', 'item', ['link' => ['k' => 'url', 'u' => self::NEW]]),
        ];
    }

    /**
     * The check over a table whose last night found the dead address failing and the fine one answering
     *
     * @param bool $checking whether the nightly check is switched on
     * @return LinkedAddresses
     */
    private function check(bool $checking): LinkedAddresses
    {
        $table = new AddressCheckTableFake([self::FINE => '2026-12-09 03:10:13']);
        $table->record(self::DEAD, new AddressAnswer(AddressOutcome::Dead, 404), '2026-12-09 03:10:12');

        return $this->over($table, $checking);
    }

    /**
     * The check over a table of checked addresses, in a shop that answers every path but those given
     *
     * @param AddressCheckTableFake $table
     * @param bool $checking whether the nightly check is switched on
     * @param array<int, array<string, PathVerdict>> $verdicts store view → path → what the lookups tell
     * @return LinkedAddresses
     */
    private function over(AddressCheckTableFake $table, bool $checking = true, array $verdicts = []): LinkedAddresses
    {
        $kinds = ReferenceKindsFixture::kinds();
        $setting = new AddressCheckingFake($checking);

        return new LinkedAddresses(
            new CheckFixture(),
            new TypedAddresses(
                new ReferenceWalk($kinds, $kinds, new ValuesReader(new TreeFactoryFake())),
                new UnfinishedAddress()
            ),
            $table,
            $setting,
            new ShopPathAnswers(new ShopPathsFake($verdicts), $table, $setting, new UtcClockFake(self::NOW)),
            new StoreSpread()
        );
    }
}
