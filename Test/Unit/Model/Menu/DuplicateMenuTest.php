<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Menu;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\CopiedTree;
use Hryvinskyi\MegaMenu\Model\Menu\FreeCode;
use Hryvinskyi\MegaMenu\Model\Menu\Management\DuplicateMenu;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Menu\TakenCodesInterface;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuStoreFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A duplicate takes an identifier no menu has, whatever the length of the one it is copied from; one another
 * duplicate took a moment before gives way to the next free one, and only when no attempt could take one is the
 * copy refused
 */
class DuplicateMenuTest extends TestCase
{
    private const SOURCE = 7;
    private const COPY = 9;

    /**
     * Identifiers another duplicate takes between the read of the taken ones and the insert, attempt after attempt
     *
     * @return array<string, array{int, list<string>, string|null}>
     */
    public static function races(): array
    {
        return [
            'another duplicate took the first identifier' => [
                1,
                ['main-menu-copy', 'main-menu-copy-2'],
                'main-menu-copy-2',
            ],
            'another duplicate took every identifier tried' => [
                PHP_INT_MAX,
                ['main-menu-copy', 'main-menu-copy-2', 'main-menu-copy-3', 'main-menu-copy-4', 'main-menu-copy-5'],
                null,
            ],
        ];
    }

    /**
     * @param list<string> $tried
     */
    #[DataProvider('races')]
    public function testADuplicateTakesTheNextFreeIdentifierWhenAnotherTookItsOwn(
        int $raced,
        array $tried,
        ?string $stored
    ): void {
        $taken = ['main-menu'];
        $attempts = [];
        $created = [];
        $store = $this->createStub(MenuCreationInterface::class);
        $codes = $this->createStub(TakenCodesInterface::class);
        $codes->method('isTaken')->willReturnCallback(
            static function (string $code) use (&$taken): bool {
                return in_array($code, $taken, true);
            }
        );
        $store->method('insert')->willReturnCallback(
            static function (string $code) use (&$taken, &$attempts, &$created, $raced): int {
                $attempts[] = $code;
                if (count($attempts) <= $raced) {
                    $taken[] = $code;
                    throw new MenuRefusedException(__('Taken.'), MenuRefusal::IdentifierTaken, $code);
                }
                $created[] = $code;

                return self::COPY;
            }
        );

        try {
            $this->duplicating($store, $codes)->duplicate(self::SOURCE, 'admin');
            $refused = null;
        } catch (MenuRefusedException $refusal) {
            $refused = $refusal->getReason();
        }

        self::assertSame(
            [$tried, $stored === null ? [] : [$stored], $stored === null ? MenuRefusal::IdentifierTaken : null],
            [$attempts, $created, $refused]
        );
    }

    public function testACopyOfTheLongestIdentifierIsNumberedWhenTheFirstCopyIsThere(): void
    {
        $longest = str_repeat('a', MenuCode::MAX_LENGTH);
        $factory = new MenuFactoryFake();
        $design = (new MenuDesignReader($factory))->defaults();
        $store = new MenuStoreFake([
            $factory->menu(
                self::SOURCE,
                $longest,
                'Main menu',
                MenuInterface::PLACE_HEADER,
                [1],
                $design,
                '2026-12-04 10:00:00',
                'admin'
            ),
            $factory->menu(
                8,
                substr($longest, 0, MenuCode::MAX_LENGTH - 5) . '-copy',
                'Main menu (copy)',
                MenuInterface::PLACE_HEADER,
                [],
                $design,
                '2026-12-04 10:00:00',
                'admin'
            ),
        ]);

        $copy = $this->duplicating($store, $store, $store)->duplicate(self::SOURCE, 'admin');

        self::assertSame(substr($longest, 0, MenuCode::MAX_LENGTH - 7) . '-copy-2', $copy->getCode());
    }

    private function duplicating(
        MenuCreationInterface $store,
        TakenCodesInterface $codes,
        ?MenuRepositoryInterface $repository = null
    ): DuplicateMenu {
        $factory = new MenuFactoryFake();
        $menus = $repository ?? $this->oneMenuNamedMainMenu();
        $versions = $this->createStub(DraftStoreInterface::class);
        $versions->method('draftOf')->willReturn($factory->version(
            2,
            self::SOURCE,
            VersionInterface::KIND_DRAFT,
            null,
            '',
            F::menu([F::item('i_draft')]),
            null,
            null,
            null,
            null,
            '2026-12-04 10:00:00',
            'admin',
            ''
        ));
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-04 10:00:00', new \DateTimeZone('UTC')));

        return new DuplicateMenu(
            $menus,
            $store,
            new FreeCode(new MenuCode(), $codes),
            new CopiedTree($versions, new CurrentRegular(
                $this->createStub(RegularStoreInterface::class),
                new LiveVersionRule(),
                $clock
            )),
            new MenuName()
        );
    }

    /**
     * A shop whose every menu reads as "Main menu" with the identifier `main-menu`
     *
     * @return MenuRepositoryInterface
     */
    private function oneMenuNamedMainMenu(): MenuRepositoryInterface
    {
        $factory = new MenuFactoryFake();
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willReturnCallback(static fn (int $id): MenuInterface => $factory->menu(
            $id,
            'main-menu',
            'Main menu',
            MenuInterface::PLACE_HEADER,
            [1],
            (new MenuDesignReader($factory))->defaults(),
            '2026-12-04 10:00:00',
            'admin'
        ));

        return $menus;
    }
}
