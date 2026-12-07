<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture as K;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A reference travels to another shop without this shop's row IDs, and arrives as that shop's own reference, or as
 * nothing with the address to keep in its place
 */
class ReferenceTransferTest extends TestCase
{
    public function testACategoryTravelsByItsPathAndAddressAndComesBackAsItsId(): void
    {
        $kind = K::kinds()->portableOf('cat');

        $portable = $kind->export(K::values(['k' => 'cat', 'id' => 12]));

        self::assertSame(['k' => 'cat', 'path' => 'women/bags', 'address' => '/women/bags.html'], $portable);
        self::assertSame(['k' => 'cat', 'id' => 12], $kind->import($portable));
    }

    public function testACategoryWhosePathThisShopDoesNotHaveArrivesAsNothingWithItsAddressToKeep(): void
    {
        $kind = K::kinds()->portableOf('cat');
        $portable = ['k' => 'cat', 'path' => 'men/shoes', 'address' => '/men/shoes.html'];

        self::assertNull($kind->import($portable));
        self::assertSame('/men/shoes.html', $kind->addressOf($portable));
    }

    public function testAPageTravelsByItsIdentifierAndComesBackWhenThisShopHasAPageWithIt(): void
    {
        $kind = K::kinds()->portableOf('cms');

        $portable = $kind->export(K::values(['k' => 'cms', 'id' => 'imprint']));

        self::assertSame(['k' => 'cms', 'id' => 'imprint', 'address' => '/imprint'], $portable);
        self::assertSame(['k' => 'cms', 'id' => 'imprint'], $kind->import($portable));
    }

    public function testAPageThisShopDoesNotHaveArrivesAsNothingWithItsAddressToKeep(): void
    {
        $kind = K::kinds()->portableOf('cms');
        $portable = ['k' => 'cms', 'id' => 'lookbook', 'address' => '/lookbook'];

        self::assertNull($kind->import($portable));
        self::assertSame('/lookbook', $kind->addressOf($portable));
    }

    /**
     * @return array<string, array{array<string, string|int>}>
     */
    public static function shopFreeReferences(): array
    {
        return [
            'an address' => [['k' => 'url', 'u' => '/sale']],
            'no link' => [['k' => 'none']],
            'the root category' => [['k' => 'root']],
            'the category of the tab' => [['k' => 'tab']],
        ];
    }

    /**
     * @param array<string, string|int> $reference
     */
    #[DataProvider('shopFreeReferences')]
    public function testAReferenceThatNamesNoRowOfTheShopTravelsUnchanged(array $reference): void
    {
        $code = $reference['k'];
        self::assertIsString($code);
        $kind = K::kinds()->portableOf($code);

        self::assertSame(
            ['exported' => $reference, 'imported' => $reference, 'address to keep' => ''],
            [
                'exported' => $kind->export(K::values($reference)),
                'imported' => $kind->import($reference),
                'address to keep' => $kind->addressOf($reference),
            ]
        );
    }
}
