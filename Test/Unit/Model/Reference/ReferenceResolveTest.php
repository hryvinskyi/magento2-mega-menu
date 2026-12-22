<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture as K;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\WriteContextFake;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A reference answers, for one store view, whether its thing is there, where it leads, its name and its category
 */
class ReferenceResolveTest extends TestCase
{
    private const NOWHERE = ['url' => null, 'external' => false, 'target' => ''];

    /**
     * @return array<string, array{array<string, mixed>, WriteContextInterface, array<string, mixed>}>
     */
    public static function references(): array
    {
        $outsideTab = new WriteContextFake();

        return [
            'an active category leads to its page under its name' => [
                ['k' => 'cat', 'id' => 12],
                $outsideTab,
                ['available' => true, 'url' => K::BASE . 'women/bags.html', 'external' => false, 'target' => 'c12',
                    'name' => 'Bags', 'category' => 12],
            ],
            'an inactive category is not available and keeps the address it would have' => [
                ['k' => 'cat', 'id' => 13],
                $outsideTab,
                ['available' => false, 'url' => K::BASE . 'last-season.html', 'external' => false, 'target' => 'c13',
                    'name' => 'Last season', 'category' => 13],
            ],
            'a category the store view does not have is not available and leads nowhere' => [
                ['k' => 'cat', 'id' => 99],
                $outsideTab,
                ['available' => false] + self::NOWHERE + ['name' => '', 'category' => null],
            ],
            'a page the store view shows leads to it under its title' => [
                ['k' => 'cms', 'id' => 'contact'],
                $outsideTab,
                ['available' => true, 'url' => K::BASE . 'contact', 'external' => false, 'target' => 'pcontact',
                    'name' => 'Contact us', 'category' => null],
            ],
            'a page that is switched off is not available and keeps the address it would have' => [
                ['k' => 'cms', 'id' => 'fair'],
                $outsideTab,
                ['available' => false, 'url' => K::BASE . 'fair', 'external' => false, 'target' => 'pfair',
                    'name' => 'Summer fair', 'category' => null],
            ],
            'a page the store view does not have is not available and leads nowhere' => [
                ['k' => 'cms', 'id' => 'imprint'],
                $outsideTab,
                ['available' => false] + self::NOWHERE + ['name' => '', 'category' => null],
            ],
            'a path is put after the store view\'s base address' => [
                ['k' => 'url', 'u' => '/sale'],
                $outsideTab,
                ['available' => true, 'url' => K::BASE . 'sale', 'external' => false, 'target' => '',
                    'name' => '', 'category' => null],
            ],
            'an absolute address on the shop\'s host stays inside the shop' => [
                ['k' => 'url', 'u' => 'https://shop.test/blog'],
                $outsideTab,
                ['available' => true, 'url' => 'https://shop.test/blog', 'external' => false, 'target' => '',
                    'name' => '', 'category' => null],
            ],
            'an absolute address on another host leads outside the shop' => [
                ['k' => 'url', 'u' => 'https://other.example/look'],
                $outsideTab,
                ['available' => true, 'url' => 'https://other.example/look', 'external' => true, 'target' => '',
                    'name' => '', 'category' => null],
            ],
            'an address without a host is written as typed' => [
                ['k' => 'url', 'u' => 'mailto:help@shop.test'],
                $outsideTab,
                ['available' => true, 'url' => 'mailto:help@shop.test', 'external' => false, 'target' => '',
                    'name' => '', 'category' => null],
            ],
            'an address typed no further than its scheme is a title without a link' => [
                ['k' => 'url', 'u' => 'https://'],
                $outsideTab,
                ['available' => true] + self::NOWHERE + ['name' => '', 'category' => null],
            ],
            'no link is available and leads nowhere' => [
                ['k' => 'none'],
                $outsideTab,
                ['available' => true] + self::NOWHERE + ['name' => '', 'category' => null],
            ],
            'the root category is the store view\'s root, without a link' => [
                ['k' => 'root'],
                $outsideTab,
                ['available' => true] + self::NOWHERE + ['name' => '', 'category' => 2],
            ],
            'the category of the tab inside a tab is the tab\'s category, without a link' => [
                ['k' => 'tab'],
                new WriteContextFake(1, 21),
                ['available' => true] + self::NOWHERE + ['name' => '', 'category' => 21],
            ],
            'the category of the tab outside a tab is not available' => [
                ['k' => 'tab'],
                $outsideTab,
                ['available' => false] + self::NOWHERE + ['name' => '', 'category' => null],
            ],
        ];
    }

    /**
     * @param array<string, mixed> $reference
     * @param array<string, mixed> $expected
     */
    #[DataProvider('references')]
    public function testAReferenceIsAnsweredForTheStoreView(
        array $reference,
        WriteContextInterface $context,
        array $expected
    ): void {
        $code = $reference['k'];
        self::assertIsString($code);

        $resolved = K::kinds()->resolverOf($code)->resolve(K::values($reference), $context);

        $link = $resolved->getLink();
        self::assertSame(
            $expected,
            [
                'available' => $resolved->isAvailable(),
                'url' => $link?->getUrl(),
                'external' => $link?->isExternal() ?? false,
                'target' => $link?->getTarget() ?? '',
                'name' => $resolved->getName(),
                'category' => $resolved->getCategoryId(),
            ]
        );
    }
}
