<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Transfer;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\TransferFixture as F;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class CampaignIdentifierReuseTest extends TestCase
{
    private const OUTLET = ['k' => 'item', 'link' => ['k' => 'cat', 'path' => 'outlet', 'address' => '/outlet.html']];

    /**
     * @return array<string,array{list<array<string,mixed>>,int}>
     */
    public static function siblings(): array
    {
        return [
            'the next addition follows the reclaimed identifier' => [[], 1],
            'another omission between the additions still counts' => [[['id' => 'z'] + self::OUTLET], 2],
        ];
    }

    /**
     * @param list<array<string,mixed>> $between
     */
    #[DataProvider('siblings')]
    public function testReplayKeepsTheOrderWhenAnOmittedRegularItemReusedACampaignId(array $between, int $to): void
    {
        $fixture = new F();
        $item = ['k' => 'item', 'link' => ['k' => 'none']];
        $changes = [
            ['op' => 'add', 'id' => 'x', 'in' => '', 'to' => 0, 'part' => $item],
            ['op' => 'add', 'id' => 'y', 'in' => '', 'to' => $to, 'part' => $item],
        ];
        $regular = [['id' => 'x'] + self::OUTLET, ...$between, TreeFixture::item('a')];
        $file = F::file([F::menu($regular, ['campaigns' => [['name' => 'Sale', 'changes' => $changes]]])]);

        $fixture->import()->import($file, ['cat:outlet' => MissingLinkChoice::LeaveOut], 'admin');
        $stored = TreeFixture::parser()->parseChanges($fixture->versions->campaigns[0]['changes']);
        $tree = TreeFixture::changes()->apply($fixture->menus->inserted[0]['draft'], $stored);

        self::assertSame(['x', 'y', 'a'], $tree->getIds());
    }
}
