<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressPolicy;
use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTarget;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\AddressValueFactoryFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\HostResolverFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The server requests only a public http or https address: one with no credentials, whose host has an address and
 * none of whose addresses lies in a private, loopback, link-local, shared, documentation, multicast or reserved
 * network; and it connects to the address it checked
 */
class AddressPolicyTest extends TestCase
{
    private const HOST = 'host.example.com';
    private const PUBLIC_V4 = '93.184.215.14';

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function refusedAddresses(): array
    {
        $ofHost = static fn (string ...$addresses): array => ['https://' . self::HOST . '/page', array_values($addresses)];

        return [
            'a file' => ['file:///etc/passwd', []],
            'an ftp address' => ['ftp://' . self::HOST . '/', [self::PUBLIC_V4]],
            'a gopher address' => ['gopher://' . self::HOST . ':70/_', [self::PUBLIC_V4]],
            'credentials' => ['https://admin:secret@' . self::HOST . '/', [self::PUBLIC_V4]],
            'no host' => ['https:///page', []],
            'a host with no address' => $ofHost(),
            'a host with a public and a private address' => $ofHost(self::PUBLIC_V4, '10.0.0.7'),
            'an IPv4 address in a short form' => ['http://127.1/', []],
            'an IPv4 address as one number' => ['http://2130706433/', []],
            'an IPv4 address in hexadecimal' => ['http://0x7f.0.0.1/', []],
            'a host that is no name' => ['http://exa_mple%2ecom/', [self::PUBLIC_V4]],
            'a loopback address typed' => ['http://127.0.0.1/', []],
            'an IPv6 loopback address typed' => ['http://[::1]/', []],
            'this network, 0.0.0.0/8' => $ofHost('0.0.0.0'),
            'private, 10.0.0.0/8' => $ofHost('10.1.2.3'),
            'shared, 100.64.0.0/10' => $ofHost('100.64.0.1'),
            'shared, the last of 100.64.0.0/10' => $ofHost('100.127.255.255'),
            'loopback, 127.0.0.0/8' => $ofHost('127.0.0.1'),
            'the cloud metadata address, 169.254.0.0/16' => $ofHost('169.254.169.254'),
            'private, 172.16.0.0/12' => $ofHost('172.16.0.1'),
            'private, the last of 172.16.0.0/12' => $ofHost('172.31.255.255'),
            'protocol assignments, 192.0.0.0/24' => $ofHost('192.0.0.8'),
            'documentation, 192.0.2.0/24' => $ofHost('192.0.2.1'),
            'the 6to4 relay, 192.88.99.0/24' => $ofHost('192.88.99.1'),
            'private, 192.168.0.0/16' => $ofHost('192.168.1.1'),
            'benchmarking, 198.18.0.0/15' => $ofHost('198.19.255.255'),
            'documentation, 198.51.100.0/24' => $ofHost('198.51.100.1'),
            'documentation, 203.0.113.0/24' => $ofHost('203.0.113.1'),
            'multicast, 224.0.0.0/4' => $ofHost('224.0.0.1'),
            'reserved, 240.0.0.0/4' => $ofHost('255.255.255.255'),
            'IPv6 unspecified, ::' => $ofHost('::'),
            'IPv6 loopback, ::1' => $ofHost('::1'),
            'IPv4-compatible IPv6, ::/96' => $ofHost('::127.0.0.1'),
            'IPv6 discard, 100::/64' => $ofHost('100::1'),
            'IPv6 protocol assignments and Teredo, 2001::/23' => $ofHost('2001::1'),
            'IPv6 documentation, 2001:db8::/32' => $ofHost('2001:db8::1'),
            'IPv6 6to4, 2002::/16' => $ofHost('2002:7f00:1::1'),
            'IPv6 local NAT64, 64:ff9b:1::/48' => $ofHost('64:ff9b:1::1'),
            'IPv6 unique local, fc00::/7' => $ofHost('fd00::1'),
            'IPv6 link-local, fe80::/10' => $ofHost('fe80::1'),
            'IPv6 site-local, fec0::/10' => $ofHost('fec0::1'),
            'IPv6 multicast, ff00::/8' => $ofHost('ff02::1'),
            'IPv4-mapped loopback, ::ffff:0:0/96' => $ofHost('::ffff:127.0.0.1'),
            'NAT64 of a private address, 64:ff9b::/96' => $ofHost('64:ff9b::a00:1'),
        ];
    }

    /**
     * @param list<string> $addresses what the host of the address resolves to
     */
    #[DataProvider('refusedAddresses')]
    public function testAnAddressTheServerMustNotReachIsRefused(string $url, array $addresses): void
    {
        $policy = new AddressPolicy(
            new HostResolverFake([self::HOST => $addresses]),
            new AddressValueFactoryFake()
        );

        self::assertNull($policy->targetOf($url));
    }

    /**
     * @return array<string, array{string, string, array{string, string, int, string}}>
     */
    public static function publicAddresses(): array
    {
        return [
            'https, the port it implies' => [
                'https://' . self::HOST . '/sale?page=2#top',
                self::PUBLIC_V4,
                ['https://' . self::HOST . '/sale?page=2', self::HOST, 443, self::PUBLIC_V4],
            ],
            'http, a port of its own, a scheme in capitals' => [
                'HTTP://' . self::HOST . ':8080',
                self::PUBLIC_V4,
                ['http://' . self::HOST . ':8080/', self::HOST, 8080, self::PUBLIC_V4],
            ],
            'just before 100.64.0.0/10' => [
                'https://' . self::HOST . '/',
                '100.63.255.255',
                ['https://' . self::HOST . '/', self::HOST, 443, '100.63.255.255'],
            ],
            'just after 100.64.0.0/10' => [
                'https://' . self::HOST . '/',
                '100.128.0.0',
                ['https://' . self::HOST . '/', self::HOST, 443, '100.128.0.0'],
            ],
            'just after 172.16.0.0/12' => [
                'https://' . self::HOST . '/',
                '172.32.0.0',
                ['https://' . self::HOST . '/', self::HOST, 443, '172.32.0.0'],
            ],
            'a public IPv6 address' => [
                'https://' . self::HOST . '/',
                '2606:2800:21f:cb07:6820:80da:af6b:8b2c',
                ['https://' . self::HOST . '/', self::HOST, 443, '2606:2800:21f:cb07:6820:80da:af6b:8b2c'],
            ],
            'IPv4-mapped public address' => [
                'https://' . self::HOST . '/',
                '::ffff:8.8.8.8',
                ['https://' . self::HOST . '/', self::HOST, 443, '::ffff:8.8.8.8'],
            ],
        ];
    }

    /**
     * @param array{string, string, int, string} $target
     */
    #[DataProvider('publicAddresses')]
    public function testAPublicAddressIsRequestedAtTheAddressItsHostResolvedTo(
        string $url,
        string $address,
        array $target
    ): void {
        $policy = new AddressPolicy(
            new HostResolverFake([self::HOST => [$address]]),
            new AddressValueFactoryFake()
        );

        self::assertSame($target, self::described($policy->targetOf($url)));
    }

    public function testATypedPublicAddressIsRequestedAsTypedWithoutAskingTheNameService(): void
    {
        $resolver = new HostResolverFake();
        $policy = new AddressPolicy($resolver, new AddressValueFactoryFake());

        self::assertSame(
            [
                ['http://93.184.215.14/a', '93.184.215.14', 80, '93.184.215.14'],
                ['https://[2606:2800:21f:cb07:6820:80da:af6b:8b2c]/b', '2606:2800:21f:cb07:6820:80da:af6b:8b2c',
                    443, '2606:2800:21f:cb07:6820:80da:af6b:8b2c'],
                [],
            ],
            [
                self::described($policy->targetOf('http://93.184.215.14/a')),
                self::described($policy->targetOf('https://[2606:2800:21f:cb07:6820:80da:af6b:8b2c]/b')),
                $resolver->asked,
            ]
        );
    }

    public function testAHostInAnotherScriptIsResolvedAndRequestedInItsAsciiForm(): void
    {
        $resolver = new HostResolverFake(['xn--bcher-kva.example' => [self::PUBLIC_V4]]);
        $policy = new AddressPolicy($resolver, new AddressValueFactoryFake());

        self::assertSame(
            ['https://xn--bcher-kva.example/neu', 'xn--bcher-kva.example', 443, self::PUBLIC_V4],
            self::described($policy->targetOf('https://bücher.example/neu'))
        );
    }

    /**
     * @return array{string, string, int, string}|array{}
     */
    private static function described(?CheckedTarget $target): array
    {
        if ($target === null) {
            return [];
        }

        return [$target->getUrl(), $target->getHost(), $target->getPort(), $target->getAddress()];
    }
}
