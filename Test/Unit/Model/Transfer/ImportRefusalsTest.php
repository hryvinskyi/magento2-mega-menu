<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidExportException;
use Hryvinskyi\MegaMenuApi\Api\Exception\NotAMenuExportException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A file that is not a menu export, or is one with a fault, is refused before anything of it is written
 */
class ImportRefusalsTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function notExports(): array
    {
        return [
            'not JSON' => ['{"mega_menu_export": 1,', ''],
            'a JSON list' => ['[1, 2]', ''],
            'an object that starts with another member' => [
                '{"navigation": {"items": []}, "mega_menu_export": 1}',
                'navigation',
            ],
            'a first member longer than the answer names' => [
                '{"' . str_repeat('n', 100) . '": 1}',
                str_repeat('n', 64),
            ],
            'a file larger than 2 MB' => [
                '{"mega_menu_export": 1, "pad": "' . str_repeat('a', 2 * 1024 * 1024) . '"}',
                '',
            ],
            'a file nested deeper than the limit' => [
                '{"mega_menu_export": 1, "menus": ' . str_repeat('[', 40) . str_repeat(']', 40) . '}',
                '',
            ],
        ];
    }

    #[DataProvider('notExports')]
    public function testAFileThatIsNotAMenuExportIsRefusedNamingWhatItStartsWith(
        string $file,
        string $firstMember
    ): void {
        $fixture = new F();

        try {
            $fixture->import()->import($file, [], 'admin');
            self::fail('The file was read as a menu export.');
        } catch (NotAMenuExportException $refusal) {
            self::assertSame(
                [$firstMember, [], []],
                [$refusal->getFirstMember(), $fixture->menus->inserted, $fixture->versions->campaigns]
            );
        }
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function faults(): array
    {
        $menu = F::menu([['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']]]);
        $campaign = ['name' => 'Black Friday', 'starts_at' => '2026-11-27 00:00:00', 'ends_at' => '2026-11-30 23:59:59',
            'changes' => []];

        return [
            'a format of a newer version' => [
                str_replace('"mega_menu_export":1', '"mega_menu_export":2', F::file([$menu])),
                'mega_menu_export',
            ],
            'no menus' => ['{"mega_menu_export":1,"shop":"staging.example.com"}', 'menus'],
            'a member the format does not have' => [F::file([$menu + ['colour' => 'red']]), 'menus[0].colour'],
            'a name of 256 characters' => [
                F::file([array_replace($menu, ['name' => str_repeat('n', 256)])]),
                'menus[0].name',
            ],
            'a place that is neither' => [F::file([array_replace($menu, ['place' => 'footer'])]), 'menus[0].place'],
            'a campaign that ends before it starts' => [
                F::file([array_replace($menu, ['campaigns' => [
                    array_replace(
                        $campaign,
                        ['starts_at' => '2026-11-30 00:00:00', 'ends_at' => '2026-11-27 00:00:00']
                    ),
                ]])]),
                'menus[0].campaigns[0].ends_at',
            ],
            'a campaign with a start and no end' => [
                F::file([array_replace($menu, ['campaigns' => [array_diff_key($campaign, ['ends_at' => 0])]])]),
                'menus[0].campaigns[0].ends_at',
            ],
            'a campaign with an end and no start' => [
                F::file([array_replace($menu, ['campaigns' => [array_diff_key($campaign, ['starts_at' => 0])]])]),
                'menus[0].campaigns[0].starts_at',
            ],
            'more references than a file may hold' => [
                F::file([F::menu(array_map(
                    static fn (int $index): array => ['id' => 'i_' . $index, 'k' => 'item', 'link' => ['k' => 'none']],
                    range(0, ExportFormat::MAX_REFERENCES)
                ))]),
                sprintf('menus[0].regular.kids[%d].link', ExportFormat::MAX_REFERENCES),
            ],
            'a tree with a fault' => [
                F::file([F::menu([['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none'], 'badge' => 5]])]),
                'menus[0].regular.kids[0].badge',
            ],
        ];
    }

    #[DataProvider('faults')]
    public function testAMenuExportWithAFaultIsRefusedNamingThePlaceOfTheFault(string $file, string $path): void
    {
        $fixture = new F();

        try {
            $fixture->import()->import($file, [], 'admin');
            self::fail('The file was read without a fault.');
        } catch (InvalidExportException $refusal) {
            self::assertSame(
                [$path, [], []],
                [$refusal->getPath(), $fixture->menus->inserted, $fixture->versions->campaigns]
            );
        }
    }
}
