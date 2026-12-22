<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\HostResolverInterface;

/**
 * Decides whether the server may request an address, and which network address the request connects to
 *
 * The server requests addresses a person typed, and addresses their answers redirect to, so an address could point
 * it at the shop's own network. Refused, without a request:
 * - every scheme but `http` and `https`, and an address with a user name or a password;
 * - an address with no host, a host that is no name (`_`, `%`), and an IPv4 address in any form but four decimal
 *   numbers (`127.1`, `2130706433`, `0x7f.0.0.1`), which HTTP clients read as an address the name service never sees;
 * - a host with no address, and a host any of whose addresses lies in a network that is not the public internet:
 *   private, loopback, link-local (the cloud metadata address among them), shared, documentation, benchmarking,
 *   multicast or reserved, in IPv4 and in IPv6, and an IPv4-mapped or NAT64 IPv6 address of any of those.
 *
 * A host is resolved once; the request connects to its first address, which was checked, and a name service that
 * answers differently a moment later cannot lead it anywhere else. A host in another script is resolved and requested
 * in its ASCII form. The address requested has no credentials and no fragment.
 */
class AddressPolicy
{
    private const SCHEMES = ['http' => 80, 'https' => 443];

    /**
     * IPv4 networks that are not the public internet
     */
    private const IPV4_REFUSED = [
        '0.0.0.0/8',
        '10.0.0.0/8',
        '100.64.0.0/10',
        '127.0.0.0/8',
        '169.254.0.0/16',
        '172.16.0.0/12',
        '192.0.0.0/24',
        '192.0.2.0/24',
        '192.88.99.0/24',
        '192.168.0.0/16',
        '198.18.0.0/15',
        '198.51.100.0/24',
        '203.0.113.0/24',
        '224.0.0.0/4',
        '240.0.0.0/4',
    ];

    /**
     * IPv6 networks that are not the public internet; the unspecified, loopback and IPv4-compatible addresses are
     * all inside `::/96`
     */
    private const IPV6_REFUSED = [
        '::/96',
        '100::/64',
        '2001::/23',
        '2001:db8::/32',
        '2002::/16',
        '64:ff9b:1::/48',
        'fc00::/7',
        'fe80::/10',
        'fec0::/10',
        'ff00::/8',
    ];

    /**
     * IPv6 networks whose last 32 bits are an IPv4 address the request reaches: IPv4-mapped and NAT64
     */
    private const IPV6_CARRYING_IPV4 = ['::ffff:0:0/96', '64:ff9b::/96'];

    /**
     * An IPv4 address in a form HTTP clients accept and the name service never sees: up to four parts, each a
     * decimal, octal or hexadecimal number
     */
    private const NUMERIC_HOST = '~^(?:0x[0-9a-f]*|[0-9]+)(?:\.(?:0x[0-9a-f]*|[0-9]+)){0,3}$~i';

    /**
     * @param HostResolverInterface $resolver
     * @param AddressValueFactoryInterface $values
     */
    public function __construct(
        private readonly HostResolverInterface $resolver,
        private readonly AddressValueFactoryInterface $values
    ) {
    }

    /**
     * What the server requests for an address, and where it connects
     *
     * @param string $url
     * @return CheckedTarget|null Null when the address is refused
     */
    public function targetOf(string $url): ?CheckedTarget
    {
        $parts = parse_url($url);
        if (!is_array($parts) || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = strtolower($parts['host'] ?? '');
        if (!isset(self::SCHEMES[$scheme]) || $host === '') {
            return null;
        }
        [$host, $addresses] = $this->resolved($host);
        if ($addresses === [] || !$this->allPublic($addresses)) {
            return null;
        }
        $port = $parts['port'] ?? self::SCHEMES[$scheme];

        return $this->values->target(
            $scheme . '://' . $this->inAddress($host) . (isset($parts['port']) ? ':' . $port : '')
            . ($parts['path'] ?? '/') . (isset($parts['query']) ? '?' . $parts['query'] : ''),
            $host,
            $port,
            $addresses[0]
        );
    }

    /**
     * A host in the form it is requested in, and its addresses: a typed address is its own, a name is resolved
     *
     * @param string $host As the address names it, in lower case
     * @return array{string, list<string>} No addresses when the host is no name or has none
     */
    private function resolved(string $host): array
    {
        if (str_starts_with($host, '[') && str_ends_with($host, ']')) {
            $address = substr($host, 1, -1);

            return [$address, filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false ? [] : [$address]];
        }
        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return [$host, [$host]];
        }
        $host = rtrim($host, '.');
        if (preg_match(self::NUMERIC_HOST, $host) === 1) {
            return [$host, []];
        }
        $ascii = idn_to_ascii($host, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        if ($ascii === false || filter_var($ascii, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            return [$host, []];
        }

        return [$ascii, $this->resolver->addressesOf($ascii)];
    }

    /**
     * A host as it stands in an address: an IPv6 address in brackets
     *
     * @param string $host
     * @return string
     */
    private function inAddress(string $host): string
    {
        return str_contains($host, ':') ? '[' . $host . ']' : $host;
    }

    /**
     * Whether every address lies on the public internet
     *
     * @param list<string> $addresses
     * @return bool
     */
    private function allPublic(array $addresses): bool
    {
        foreach ($addresses as $address) {
            $packed = inet_pton($address);
            if ($packed === false || !$this->isPublic($packed)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Whether a packed IPv4 or IPv6 address lies on the public internet
     *
     * @param string $packed
     * @return bool
     */
    private function isPublic(string $packed): bool
    {
        if (strlen($packed) === 4) {
            return !$this->inAny($packed, self::IPV4_REFUSED);
        }
        if ($this->inAny($packed, self::IPV6_CARRYING_IPV4)) {
            return $this->isPublic(substr($packed, 12));
        }

        return !$this->inAny($packed, self::IPV6_REFUSED);
    }

    /**
     * Whether a packed address lies in any of the networks
     *
     * @param string $packed
     * @param list<string> $networks In CIDR notation, of the address's family
     * @return bool
     */
    private function inAny(string $packed, array $networks): bool
    {
        foreach ($networks as $network) {
            [$base, $bits] = explode('/', $network);
            $prefix = (string)inet_pton($base);
            $whole = intdiv((int)$bits, 8);
            $rest = (int)$bits % 8;
            if (strlen($prefix) !== strlen($packed) || substr($packed, 0, $whole) !== substr($prefix, 0, $whole)) {
                continue;
            }
            $mask = (0xff << (8 - $rest)) & 0xff;
            if ($rest === 0 || (ord($packed[$whole]) & $mask) === (ord($prefix[$whole]) & $mask)) {
                return true;
            }
        }

        return false;
    }
}
