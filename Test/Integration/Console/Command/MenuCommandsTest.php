<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Console\Command;

use Hryvinskyi\MegaMenu\Console\Command\PlaceCommand;
use Hryvinskyi\MegaMenu\Console\Command\PublishCommand;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Publishing and placing a menu from the console, by its identifier and the codes of store views, with every text
 * of the shop's own data printed as text
 */
#[DbIsolation(true)]
class MenuCommandsTest extends TestCase
{
    private const DEFAULT_STORE_VIEW = 1;

    /**
     * A name as a file or a rename request may leave it: an escape sequence and the console's own style tags
     */
    private const STYLED_NAME = "Main\u{1b}[31m<error>menu</error>";

    public function testThePublishCommandMakesTheDraftLiveAsConsoleAndPrintsTheVersion(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu', [self::DEFAULT_STORE_VIEW], Menus::tree(['i_home']));
        $command = new CommandTester(Objects::create(PublishCommand::class));

        $exit = $command->execute(['identifier' => 'main-menu', '--note' => 'First menu']);

        self::assertSame(
            [0, 'Published version 1 of “Main menu”.', [[1, 'console', 'First menu']], $menu->getId()],
            [
                $exit,
                trim($command->getDisplay()),
                array_map(
                    static fn (VersionInterface $version): array => [
                        $version->getNumber(),
                        $version->getSavedBy(),
                        $version->getNote(),
                    ],
                    Menus::versionStore()->regularsOf($menu->getId())
                ),
                Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
            ]
        );
    }

    public function testThePublishCommandEndsWithOneForAnUnknownIdentifier(): void
    {
        $command = new CommandTester(Objects::create(PublishCommand::class));

        $exit = $command->execute(['identifier' => 'no-such-menu']);

        self::assertSame(
            [1, 'No menu has the identifier "no-such-menu".'],
            [$exit, trim($command->getDisplay())]
        );
    }

    public function testTheCommandsPrintAMenusNameWithoutControlCharactersOrStyleTags(): void
    {
        Menus::stored(
            'styled-menu',
            self::STYLED_NAME,
            [self::DEFAULT_STORE_VIEW],
            Menus::tree(['i_home'])
        );
        $publishing = new CommandTester(Objects::create(PublishCommand::class));
        $placing = new CommandTester(Objects::create(PlaceCommand::class));

        $publishing->execute(['identifier' => 'styled-menu']);
        $published = trim($publishing->getDisplay());
        $placing->execute(['identifier' => 'styled-menu', '--store' => ['default']]);

        self::assertSame(
            [
                'Published version 1 of “Main[31m<error>menu</error>”.',
                '“Main[31m<error>menu</error>” is placed in the header of default.',
            ],
            [$published, trim($placing->getDisplay())]
        );
    }

    public function testARefusalPrintsTheMenusNameWithoutControlCharactersOrStyleTags(): void
    {
        $menu = Menus::stored(
            'styled-menu',
            self::STYLED_NAME,
            [self::DEFAULT_STORE_VIEW],
            Menus::tree(['i_home'])
        );
        Objects::get(PublishingInterface::class)->publish($menu->getId(), 'admin');
        $command = new CommandTester(Objects::create(PublishCommand::class));

        $exit = $command->execute(['identifier' => 'styled-menu']);

        self::assertSame(
            [
                1,
                'The draft of “Main[31m<error>menu</error>” does not differ from what is live: nothing to publish.',
            ],
            [$exit, trim($command->getDisplay())]
        );
    }

    public function testThePlaceCommandPutsALiveMenuInTheHeaderOfAStoreViewNamedByItsCode(): void
    {
        $menu = Menus::stored('main-menu', 'Main menu');
        Menus::versionStore()->insertRegular(
            $menu->getId(),
            1,
            Menus::parser()->print(Menus::tree(['i_home'])),
            Menus::design(),
            '2000-01-01 00:00:00',
            '2000-01-01 00:00:00',
            'admin',
            ''
        );
        $command = new CommandTester(Objects::create(PlaceCommand::class));

        $exit = $command->execute(['identifier' => 'main-menu', '--store' => ['default']]);

        self::assertSame(
            [0, '“Main menu” is placed in the header of default.', $menu->getId()],
            [
                $exit,
                trim($command->getDisplay()),
                Objects::get(HeaderPlacementInterface::class)->menuIdOf(self::DEFAULT_STORE_VIEW),
            ]
        );
    }
}
