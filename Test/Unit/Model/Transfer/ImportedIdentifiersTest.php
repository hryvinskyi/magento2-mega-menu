<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\MenuFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;
use PHPUnit\Framework\TestCase;

/**
 * A menu of a file arrives under an identifier no menu of this shop has, however long the file's identifier is
 */
class ImportedIdentifiersTest extends TestCase
{
    private const HOME = ['id' => 'i_home', 'k' => 'item', 'link' => ['k' => 'none']];

    public function testAFileWhoseIdentifierFillsTheColumnArrivesBesideTheMenusThatCameBeforeIt(): void
    {
        $longest = str_repeat('a', MenuCode::MAX_LENGTH);
        $second = substr($longest, 0, MenuCode::MAX_LENGTH - 2) . '-2';
        $fixture = new F([], [self::menu(7, $longest), self::menu(8, $second)]);
        $file = F::file([F::menu([self::HOME], ['code' => $longest])]);

        $arrived = $fixture->import()->import($file, [], 'admin');

        self::assertSame(
            [substr($longest, 0, MenuCode::MAX_LENGTH - 2) . '-3'],
            array_map(
                static fn (ArrivedMenuInterface $menu): string => $menu->getMenu()->getCode(),
                $arrived
            )
        );
    }

    private static function menu(int $id, string $code): MenuInterface
    {
        return (new MenuFactoryFake())->menu(
            $id,
            $code,
            'Main menu',
            MenuInterface::PLACE_HEADER,
            [1],
            (new MenuDesignReader(new MenuFactoryFake()))->defaults(),
            '2026-11-16 09:30:00',
            'admin'
        );
    }
}
