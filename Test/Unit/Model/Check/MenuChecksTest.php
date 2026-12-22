<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check;

use Hryvinskyi\MegaMenu\Model\Check\MenuChecks;
use Hryvinskyi\MegaMenu\Model\Check\WrittenMenuChecks;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CheckFixture;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\WrittenMenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;
use PHPUnit\Framework\TestCase;

/**
 * Every check of the pool runs over the same draft, and the findings come back in the order of the pool, each with
 * the code, tone, part, store view and facts its check gave it. The checks of the written menu come after them, and
 * share one writing of the draft
 */
class MenuChecksTest extends TestCase
{
    public function testEveryCheckOfThePoolRunsOverTheDraftAndItsFindingsComeBackInPoolOrder(): void
    {
        $findings = new CheckFixture();
        $seen = [];
        $first = $this->check('first', function (CheckSubjectInterface $subject) use ($findings, &$seen): array {
            $seen[] = $subject;

            return [
                $findings->create('first', FindingTone::Error, 'a', 2, ['url' => 'https://example.org/']),
                $findings->create('first', FindingTone::Warn, 'b'),
            ];
        });
        $second = $this->check('second', function (CheckSubjectInterface $subject) use ($findings, &$seen): array {
            $seen[] = $subject;

            return [$findings->create('second', FindingTone::Ok, null, null, ['count' => 0])];
        });
        $subject = CheckFixture::subject([]);

        $checks = new MenuChecks(
            $this->createStub(KeptDraftMenuInterface::class),
            new WrittenMenuChecks(),
            ['zeta' => $first, 'alpha' => $second]
        );

        $rows = CheckFixture::rows($checks->run($subject));

        self::assertSame(
            [
                ['first', 'error', 'a', 2, ['url' => 'https://example.org/']],
                ['first', 'warn', 'b', null, []],
                ['second', 'ok', null, null, ['count' => 0]],
            ],
            $rows
        );
        self::assertSame([$subject, $subject], $seen);
    }

    public function testTheDraftIsWrittenOnceForEachStoreViewAndEveryCheckOfTheWrittenMenuReadsThoseMenus(): void
    {
        $polish = $this->createStub(WrittenMenuInterface::class);
        $english = $this->createStub(WrittenMenuInterface::class);
        $kept = $this->createMock(KeptDraftMenuInterface::class);
        $kept->expects(self::exactly(2))->method('menuOf')->willReturnMap([
            ['kept', CheckFixture::MENU, 1, $polish],
            ['kept', CheckFixture::MENU, 2, $english],
        ]);

        [$rows, $seen] = $this->runOverWritten($kept);

        self::assertSame(
            [['of_draft', 'ok', null, null, []], ['one', 'ok', null, null, []], ['two', 'ok', null, null, []]],
            $rows
        );
        self::assertSame([[$polish, $english], [$polish, $english]], $seen);
    }

    public function testADraftNoLongerKeptIsWrittenForNoStoreView(): void
    {
        self::assertSame([[], []], $this->runOverWritten($this->createStub(KeptDraftMenuInterface::class))[1]);
    }

    /**
     * Run a check of the draft, then two of the written menu
     *
     * @param KeptDraftMenuInterface $kept
     * @return array{list<array{string, string, string|null, int|null, array<string, string|int|bool|null>}>,
     *     list<list<WrittenMenuInterface>>} The findings, and the menus each check of the written menu read
     */
    private function runOverWritten(KeptDraftMenuInterface $kept): array
    {
        $findings = new CheckFixture();
        $one = $this->writtenCheck('one', $findings);
        $two = $this->writtenCheck('two', $findings);
        $ofDraft = $this->check('of_draft', static fn (): array => [$findings->create('of_draft', FindingTone::Ok)]);
        $checks = new MenuChecks($kept, new WrittenMenuChecks([$one, $two]), [$ofDraft]);
        $rows = CheckFixture::rows($checks->run(CheckFixture::subject([], [1, 2])));

        return [$rows, [...$one->seen, ...$two->seen]];
    }

    /**
     * A check of the written menu that says ok and keeps the menus it was handed
     *
     * @param string $code
     * @param CheckFixture $findings
     * @return WrittenMenuCheckInterface&object{seen: list<list<WrittenMenuInterface>>}
     */
    private function writtenCheck(string $code, CheckFixture $findings): WrittenMenuCheckInterface
    {
        return new class ($code, $findings) implements WrittenMenuCheckInterface {
            /**
             * @var list<list<WrittenMenuInterface>>
             */
            public array $seen = [];

            /**
             * @param string $code
             * @param CheckFixture $findings
             */
            public function __construct(private readonly string $code, private readonly CheckFixture $findings)
            {
            }

            /**
             * @inheritDoc
             */
            public function findingsIn(array $menus): array
            {
                $this->seen[] = $menus;

                return [$this->findings->create($this->code, FindingTone::Ok)];
            }
        };
    }

    /**
     * A check that answers what the callback gives it
     *
     * @param string $code
     * @param callable(CheckSubjectInterface): list<FindingInterface> $findings
     * @return MenuCheckInterface
     */
    private function check(string $code, callable $findings): MenuCheckInterface
    {
        return new class ($code, $findings) implements MenuCheckInterface {
            /**
             * @var callable(CheckSubjectInterface): list<FindingInterface>
             */
            private $findings;

            /**
             * @param string $code
             * @param callable(CheckSubjectInterface): list<FindingInterface> $findings
             */
            public function __construct(private readonly string $code, callable $findings)
            {
                $this->findings = $findings;
            }

            public function getCode(): string
            {
                return $this->code;
            }

            public function findings(CheckSubjectInterface $subject): array
            {
                return ($this->findings)($subject);
            }
        };
    }
}
