<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\Adapter\CurlHopClient;
use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTarget;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopClientInterface;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressValueFactoryFake;
use PHPUnit\Framework\TestCase;

class CurlHopClientEmptyUrlTest extends TestCase
{
    public function testAnEmptyUrlHasNoAnswerWithoutConsultingTheHost(): void
    {
        $target = $this->createMock(CheckedTarget::class);
        $target->method('getUrl')->willReturn('');
        $target->expects(self::never())->method('getHost');

        $client = new CurlHopClient(new AddressValueFactoryFake());
        $answer = $client->request(HopClientInterface::METHOD_HEAD, $target, 1.0);

        self::assertSame([0, ''], [$answer->getStatus(), $answer->getLocation()]);
    }
}
