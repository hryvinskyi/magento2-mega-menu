<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\ReferenceKindsFixture as K;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Each kind of reference takes its own fields and refuses anything else, naming the field at fault
 */
class ReferenceCheckTest extends TestCase
{
    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function takenReferences(): array
    {
        return [
            'a category by its ID' => [['k' => 'cat', 'id' => 1]],
            'a CMS page by its identifier' => [['k' => 'cms', 'id' => 'contact']],
            'an absolute https address' => [['k' => 'url', 'u' => 'https://other.example/look?x=1#y']],
            'an absolute http address' => [['k' => 'url', 'u' => 'http://shop.test/sale']],
            'a path of the shop' => [['k' => 'url', 'u' => '/sale/größe']],
            'a place on the page' => [['k' => 'url', 'u' => '#top']],
            'an e-mail address' => [['k' => 'url', 'u' => 'mailto:help@shop.test']],
            'a telephone number' => [['k' => 'url', 'u' => 'tel:+380441234567']],
            'an address of 2000 characters' => [['k' => 'url', 'u' => '/' . str_repeat('ä', 1999)]],
            'an address typed no further than its scheme' => [['k' => 'url', 'u' => 'https://']],
            'no link' => [['k' => 'none']],
            'the root category' => [['k' => 'root']],
            'the category of the tab' => [['k' => 'tab']],
        ];
    }

    /**
     * @param array<string, mixed> $reference
     */
    #[DataProvider('takenReferences')]
    public function testAReferenceItsKindTakesIsAccepted(array $reference): void
    {
        $code = $reference['k'];
        self::assertIsString($code);

        K::kinds()->checkerOf($code)->check(K::values($reference), 'kids[0].link');

        $this->addToAssertionCount(1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedReferences(): array
    {
        return [
            'a category without its ID' => [['k' => 'cat'], 'kids[0].link.id'],
            'a category ID of 0' => [['k' => 'cat', 'id' => 0], 'kids[0].link.id'],
            'a CMS page with an empty identifier' => [['k' => 'cms', 'id' => ''], 'kids[0].link.id'],
            'a script address' => [['k' => 'url', 'u' => 'javascript:alert(1)'], 'kids[0].link.u'],
            'an address that leaves the scheme to the browser' => [
                ['k' => 'url', 'u' => '//evil.example'],
                'kids[0].link.u',
            ],
            'a path a browser reads as another host' => [['k' => 'url', 'u' => '/\\evil.example'], 'kids[0].link.u'],
            'an absolute address without a host' => [['k' => 'url', 'u' => 'https:///sale'], 'kids[0].link.u'],
            'an empty address' => [['k' => 'url', 'u' => ''], 'kids[0].link.u'],
            'an address of 2001 characters' => [
                ['k' => 'url', 'u' => '/' . str_repeat('ä', 2000)],
                'kids[0].link.u',
            ],
            'a category with a field it does not take' => [['k' => 'cat', 'id' => 1, 'u' => '/x'], 'kids[0].link.u'],
            'a CMS page with a field it does not take' => [
                ['k' => 'cms', 'id' => 'contact', 'path' => 'contact'],
                'kids[0].link.path',
            ],
            'an address with a field it does not take' => [
                ['k' => 'url', 'u' => '/x', 'id' => 1],
                'kids[0].link.id',
            ],
            'no link with a field' => [['k' => 'none', 'u' => '/x'], 'kids[0].link.u'],
            'the root category with a field' => [['k' => 'root', 'id' => 2], 'kids[0].link.id'],
            'the category of the tab with a field' => [['k' => 'tab', 'id' => 2], 'kids[0].link.id'],
        ];
    }

    /**
     * @param array<string, mixed> $reference
     */
    #[DataProvider('refusedReferences')]
    public function testAReferenceItsKindDoesNotTakeIsRefusedAtTheField(array $reference, string $path): void
    {
        $code = $reference['k'];
        self::assertIsString($code);

        try {
            K::kinds()->checkerOf($code)->check(K::values($reference), 'kids[0].link');
            self::fail('The reference was accepted.');
        } catch (InvalidTreeException $e) {
            self::assertSame($path, $e->getPath());
        }
    }
}
