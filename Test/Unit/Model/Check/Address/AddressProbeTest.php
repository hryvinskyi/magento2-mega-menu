<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressPolicy;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressProbe;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressValueFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\HopClientFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\HostResolverFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StopwatchFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * What an address answered: asked with HEAD, and with GET only when HEAD is refused; redirects followed by the probe,
 * at most three, each hop checked again and connected to the address its check found, all within one deadline
 */
class AddressProbeTest extends TestCase
{
    private const SHOP = 'https://shop.example/a';
    private const RESOLVED = [
        'shop.example' => ['93.184.215.14'],
        'cdn.example' => ['151.101.1.1'],
        'intranet.example' => ['10.0.0.5'],
    ];

    public function testAnAddressTheServerMustNotReachIsRefusedWithoutARequest(): void
    {
        $client = new HopClientFake();

        self::assertSame(
            [['refused', null], []],
            [self::described($this->probe($client)->probe('ftp://shop.example/')), $client->asked()]
        );
    }

    /**
     * @return array<string, array{array<string, array{int, string}>, array{string, int|null}, list<string>}>
     */
    public static function answers(): array
    {
        return [
            'HEAD answers' => [['HEAD ' . self::SHOP => [204, '']], ['ok', 204], ['HEAD ' . self::SHOP]],
            'HEAD answers that the page is missing, no GET' => [
                ['HEAD ' . self::SHOP => [404, '']],
                ['dead', 404],
                ['HEAD ' . self::SHOP],
            ],
            'HEAD is not allowed, GET answers' => [
                ['HEAD ' . self::SHOP => [405, ''], 'GET ' . self::SHOP => [200, '']],
                ['ok', 200],
                ['HEAD ' . self::SHOP, 'GET ' . self::SHOP],
            ],
            'HEAD is not implemented, GET answers that the page is missing' => [
                ['HEAD ' . self::SHOP => [501, ''], 'GET ' . self::SHOP => [404, '']],
                ['dead', 404],
                ['HEAD ' . self::SHOP, 'GET ' . self::SHOP],
            ],
            'a redirect that names no address' => [
                ['HEAD ' . self::SHOP => [302, '']],
                ['dead', 302],
                ['HEAD ' . self::SHOP],
            ],
            'no answer' => [[], ['unreachable', null], ['HEAD ' . self::SHOP]],
        ];
    }

    /**
     * @param array<string, array{int, string}> $script
     * @param array{string, int|null} $answer
     * @param list<string> $asked
     */
    #[DataProvider('answers')]
    public function testTheAnswerOfTheAddressDecidesTheOutcome(array $script, array $answer, array $asked): void
    {
        $client = new HopClientFake($script);

        self::assertSame(
            [$answer, $asked],
            [self::described($this->probe($client)->probe(self::SHOP)), $client->asked()]
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public static function refusedHops(): array
    {
        return [
            'a host that answers a private address the second time it is asked' => ['/admin'],
            'a private host' => ['https://intranet.example/'],
            'the metadata address, without a scheme' => ['//169.254.169.254/latest/meta-data/'],
            'a file' => ['file:///etc/passwd'],
        ];
    }

    #[DataProvider('refusedHops')]
    public function testARedirectToAnAddressTheServerMustNotReachIsRefusedAtThatHop(string $location): void
    {
        $client = new HopClientFake(['HEAD ' . self::SHOP => [302, $location]]);
        $resolver = new HostResolverFake(self::RESOLVED, ['shop.example' => ['127.0.0.1']]);

        self::assertSame(
            [['refused', null], ['HEAD ' . self::SHOP]],
            [self::described($this->probe($client, $resolver)->probe(self::SHOP)), $client->asked()]
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function locations(): array
    {
        return [
            'a path' => ['/b/c?d=1', 'https://shop.example/b/c?d=1'],
            'a path beside the page' => ['b', 'https://shop.example/x/b'],
            'a query of the page' => ['?page=2', 'https://shop.example/x/y?page=2'],
            'another host, the scheme of the page' => ['//cdn.example/z', 'https://cdn.example/z'],
            'another host, another scheme' => ['http://cdn.example/z', 'http://cdn.example/z'],
        ];
    }

    #[DataProvider('locations')]
    public function testARedirectIsFollowedToTheAddressItNamesSeenFromThePageThatAnswered(
        string $location,
        string $next
    ): void {
        $first = 'https://shop.example/x/y?from=menu';
        $client = new HopClientFake(['HEAD ' . $first => [301, $location], 'HEAD ' . $next => [200, '']]);

        self::assertSame(
            [['ok', 200], ['HEAD ' . $first, 'HEAD ' . $next]],
            [self::described($this->probe($client)->probe($first)), $client->asked()]
        );
    }

    public function testEveryHopConnectsToTheAddressItsOwnCheckFound(): void
    {
        $client = new HopClientFake([
            'HEAD ' . self::SHOP => [301, 'https://cdn.example/b'],
            'HEAD https://cdn.example/b' => [200, ''],
        ]);

        $this->probe($client)->probe(self::SHOP);

        self::assertSame(
            [['shop.example', 443, '93.184.215.14'], ['cdn.example', 443, '151.101.1.1']],
            array_map(
                static fn (array $request): array => [$request['host'], $request['port'], $request['address']],
                $client->requests
            )
        );
    }

    /**
     * @return array<string, array{int, array{string, int|null}, int}>
     */
    public static function redirectChains(): array
    {
        return [
            'three redirects are followed' => [3, ['ok', 200], 4],
            'a fourth redirect is not' => [4, ['unreachable', null], 4],
        ];
    }

    /**
     * @param int $redirects
     * @param array{string, int|null} $answer
     * @param int $requests
     */
    #[DataProvider('redirectChains')]
    public function testAtMostThreeRedirectsAreFollowed(int $redirects, array $answer, int $requests): void
    {
        $script = [];
        for ($hop = 0; $hop < $redirects; $hop++) {
            $script['HEAD https://shop.example/' . $hop] = [302, '/' . ($hop + 1)];
        }
        $script['HEAD https://shop.example/' . $redirects] = [200, ''];
        $client = new HopClientFake($script);

        self::assertSame(
            [$answer, $requests],
            [self::described($this->probe($client)->probe('https://shop.example/0')), count($client->requests)]
        );
    }

    public function testEveryHopGetsWhatIsLeftOfOneDeadlineAndNoHopStartsPastIt(): void
    {
        $stopwatch = new StopwatchFake();
        $client = new HopClientFake(
            [
                'HEAD https://shop.example/0' => [302, '/1'],
                'HEAD https://shop.example/1' => [405, ''],
                'GET https://shop.example/1' => [302, '/2'],
                'HEAD https://shop.example/2' => [200, ''],
            ],
            $stopwatch,
            2.0
        );

        $answer = $this->probe($client, null, $stopwatch)->probe('https://shop.example/0');

        self::assertSame(
            [['unreachable', null], [5.0, 3.0, 1.0]],
            [self::described($answer), array_column($client->requests, 'seconds')]
        );
    }

    private function probe(
        HopClientFake $client,
        ?HostResolverFake $resolver = null,
        ?StopwatchFake $stopwatch = null
    ): AddressProbe {
        $values = new AddressValueFactoryFake();

        return new AddressProbe(
            new AddressPolicy($resolver ?? new HostResolverFake(self::RESOLVED), $values),
            $client,
            $stopwatch ?? new StopwatchFake(),
            $values
        );
    }

    /**
     * @return array{string, int|null}
     */
    private static function described(AddressAnswer $answer): array
    {
        return [$answer->getOutcome()->value, $answer->getStatusCode()];
    }
}
