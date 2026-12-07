<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Console\Command;

use Hryvinskyi\MegaMenu\Console\Command\ImportCommand;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * `hryvinskyi:mega-menu:import` reads a file on disk and creates its menus as `console`
 */
#[DbIsolation(true)]
class ImportCommandTest extends TestCase
{
    public function testTheImportCommandCreatesTheMenusOfAFileAndSaysWhatBecameOfEachMissingLink(): void
    {
        $command = new CommandTester(Objects::create(ImportCommand::class));

        $exit = $command->execute([
            'file' => $this->fileOnDisk('mega-menu-import.json', (string)json_encode([
                'mega_menu_export' => 1,
                'menus' => [[
                    'code' => 'mm-import-cmd',
                    'name' => 'Main menu',
                    'place' => 'header',
                    'design' => [],
                    'regular' => ['v' => 1, 'kids' => [
                        ['id' => 'i_look', 'k' => 'item', 't' => ['*' => 'Lookbook'], 'link' => [
                            'k' => 'cms',
                            'id' => 'mm-import-cmd-lookbook',
                            'address' => '/lookbook-ss27',
                        ]],
                        ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']],
                    ]],
                    'campaigns' => [[
                        'name' => 'Black Friday',
                        'starts_at' => '2026-11-27 00:00:00',
                        'ends_at' => '2026-11-30 23:59:59',
                        'changes' => [],
                    ]],
                ]],
            ], JSON_UNESCAPED_SLASHES)),
            '--keep-missing-as-address' => true,
        ]);

        $menu = Menus::repository()->getByCode('mm-import-cmd');
        self::assertSame(
            [
                0,
                [
                    '“Main menu (imported)” (mm-import-cmd): 2 versions, 1 links',
                    'mm-import-cmd-lookbook is kept as the address /lookbook-ss27 (Main menu › Lookbook).',
                ],
                ['Main menu (imported)', 'console'],
            ],
            [
                $exit,
                explode(PHP_EOL, trim($command->getDisplay())),
                [$menu->getName(), $menu->getUpdatedBy()],
            ]
        );
    }

    public function testTheImportCommandEndsWithOneAndTheRefusalForAFileThatIsNotAMenuExport(): void
    {
        $before = $this->codes();
        $command = new CommandTester(Objects::create(ImportCommand::class));

        $exit = $command->execute([
            'file' => $this->fileOnDisk('not-a-menu.json', '{"navigation": {"items": []}}'),
        ]);

        self::assertSame(
            [1, 'This file is not a menu export: it starts with "navigation".', $before],
            [$exit, trim($command->getDisplay()), $this->codes()]
        );
    }

    public function testTheImportCommandPrintsTextFromTheFileWithoutControlCharactersOrStyleTags(): void
    {
        $command = new CommandTester(Objects::create(ImportCommand::class));

        $exit = $command->execute([
            'file' => $this->fileOnDisk('styled.json', '{"\\u001b[31m<error>evil</error>": 1}'),
        ]);

        self::assertSame(
            [1, 'This file is not a menu export: it starts with "[31m<error>evil</error>".'],
            [$exit, trim($command->getDisplay())]
        );
    }

    /**
     * Write a file into the test application's temporary folder and answer its path
     */
    private function fileOnDisk(string $name, string $content): string
    {
        $folder = Objects::get(Filesystem::class)->getDirectoryWrite(DirectoryList::TMP);
        $folder->writeFile($name, $content);

        return $folder->getAbsolutePath($name);
    }

    /**
     * @return list<string>
     */
    private function codes(): array
    {
        return array_map(static fn (MenuInterface $menu): string => $menu->getCode(), Menus::repository()->getList());
    }
}
