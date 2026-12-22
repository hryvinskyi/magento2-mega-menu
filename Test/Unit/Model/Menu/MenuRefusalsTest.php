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
use Hryvinskyi\MegaMenu\Model\Menu\LiveChanges;
use Hryvinskyi\MegaMenu\Model\Menu\Management\CreateMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Management\RenameMenu;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuPlacement;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Menu\MenuRenamingInterface;
use Hryvinskyi\MegaMenu\Model\Menu\NewMenu;
use Hryvinskyi\MegaMenu\Model\Menu\Seed\CatalogueSeed;
use Hryvinskyi\MegaMenu\Model\Menu\Seed\CopySeed;
use Hryvinskyi\MegaMenu\Model\Menu\Seed\EmptySeed;
use Hryvinskyi\MegaMenu\Model\Menu\Seed\MenuSeeds;
use Hryvinskyi\MegaMenu\Model\Menu\StartingDesign;
use Hryvinskyi\MegaMenu\Model\Schedule\LiveVersionRule;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\RegularStoreInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\DraftContentFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A menu is refused, before anything is stored, for the first rule its request breaks: a name, then a place, then
 * the store views, then what it starts from, and last an identifier another menu has
 */
class MenuRefusalsTest extends TestCase
{
    private const MISSING_MENU = 404;

    /**
     * Each row breaks its own rule and every rule after it that it can, so a rule checked too late turns it red
     *
     * @return array<string, array{string, string, list<int>, string, int|null, MenuRefusal, string}>
     */
    public static function refusedMenus(): array
    {
        $missing = self::MISSING_MENU;
        $header = MenuInterface::PLACE_HEADER;
        $manual = MenuInterface::PLACE_MANUAL;

        return [
            'a name that is empty once trimmed' => [
                "  \t ", 'footer', [99], 'nowhere', $missing, MenuRefusal::NameMissing, '',
            ],
            'a name longer than 255 characters once trimmed' => [
                ' ' . str_repeat('ä', 256) . ' ', 'footer', [99], 'nowhere', $missing,
                MenuRefusal::NameTooLong, '',
            ],
            'a place neither the header nor by hand' => [
                'Main menu', 'footer', [99], 'nowhere', $missing, MenuRefusal::UnknownPlace, '',
            ],
            'a store view the shop does not have' => [
                'Main menu', $header, [1, 99], 'nowhere', $missing, MenuRefusal::UnknownStoreView, '',
            ],
            'a header menu with no store view' => [
                'Main menu', $header, [], 'nowhere', $missing, MenuRefusal::NoStoreView, '',
            ],
            'a seed nobody registered' => [
                'Main menu', $manual, [], 'nowhere', $missing, MenuRefusal::UnknownSeed, '',
            ],
            'a copy of a menu that does not exist' => [
                'Main menu', $manual, [], 'copy', $missing, MenuRefusal::UnknownSource, '',
            ],
            'a copy that names no menu' => [
                'Main menu', $manual, [], 'copy', null, MenuRefusal::UnknownSource, '',
            ],
            'a name whose identifier another menu has' => [
                'Main menu', $header, [1], 'empty', null, MenuRefusal::IdentifierTaken, 'main-menu',
            ],
            'a name of 255 characters once trimmed passes the name rule' => [
                '  ' . str_repeat('ä', 255) . '  ', $header, [1], 'empty', null,
                MenuRefusal::IdentifierTaken, 'menu',
            ],
        ];
    }

    /**
     * @param list<int> $storeIds
     */
    #[DataProvider('refusedMenus')]
    public function testAMenuIsRefusedForTheFirstRuleItsRequestBreaks(
        string $name,
        string $place,
        array $storeIds,
        string $seed,
        ?int $copyOf,
        MenuRefusal $reason,
        string $identifier
    ): void {
        try {
            $this->creation()->create(
                (new NewMenu())->withRequest($name, $place, $storeIds, $seed, $copyOf),
                'admin'
            );
            self::fail('The menu was created.');
        } catch (MenuRefusedException $refusal) {
            self::assertSame([$reason, $identifier], [$refusal->getReason(), $refusal->getIdentifier()]);
        }
    }

    /**
     * @return array<string, array{string, MenuRefusal}>
     */
    public static function refusedNames(): array
    {
        return [
            'a name that is empty once trimmed' => ['   ', MenuRefusal::NameMissing],
            'a name longer than 255 characters' => [str_repeat('ä', 256), MenuRefusal::NameTooLong],
        ];
    }

    #[DataProvider('refusedNames')]
    public function testARenameToANameAMenuCannotHaveIsRefusedAndNothingIsStored(
        string $name,
        MenuRefusal $reason
    ): void {
        $store = $this->createMock(MenuRenamingInterface::class);
        $store->expects(self::never())->method('rename');
        $renaming = new RenameMenu(
            new MenuName(),
            $store,
            $this->createStub(MenuRepositoryInterface::class),
            $this->createStub(CurrentRegular::class),
            $this->createStub(LiveChanges::class)
        );

        try {
            $renaming->rename(7, $name, 'admin');
            self::fail('The menu was renamed.');
        } catch (MenuRefusedException $refusal) {
            self::assertSame($reason, $refusal->getReason());
        }
    }

    /**
     * The use case over a shop with store view 1 and no menu but the one whose identifier is `main-menu`
     */
    private function creation(): CreateMenu
    {
        $store = $this->createStub(MenuCreationInterface::class);
        $store->method('insert')->willReturnCallback(
            static fn (string $code): int => throw new MenuRefusedException(
                __('Another menu has the identifier "%1".', $code),
                MenuRefusal::IdentifierTaken,
                $code
            )
        );
        $menus = $this->createStub(MenuRepositoryInterface::class);
        $menus->method('get')->willThrowException(new NoSuchEntityException(__('No such menu.')));
        $drafts = $this->createStub(DraftStoreInterface::class);
        $regulars = $this->createStub(RegularStoreInterface::class);
        $clock = $this->createStub(UtcClockInterface::class);
        $clock->method('now')->willReturn(new \DateTimeImmutable('2026-12-04 10:00:00', new \DateTimeZone('UTC')));
        $parser = TreeFixture::parser();
        $copies = new CopiedTree(
            $drafts,
            new CurrentRegular($regulars, new LiveVersionRule(), $clock),
            new DraftContentFactoryFake()
        );

        return new CreateMenu(
            new MenuName(),
            new MenuPlacement(new StoreViewsFake('default', 1, 'en_US', [1])),
            new MenuSeeds([
                'catalogue' => new CatalogueSeed($parser),
                'copy' => new CopySeed($copies),
                'empty' => new EmptySeed($parser),
            ]),
            new StartingDesign($copies, new MenuDesignReader(new MenuFactoryFake())),
            new MenuCode(),
            $store,
            $menus
        );
    }
}
