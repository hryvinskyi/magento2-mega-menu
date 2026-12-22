<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\HostResolverInterface;

/**
 * A name service that knows the names a test gives it, and may answer a name differently once it was asked
 */
class HostResolverFake implements HostResolverInterface
{
    /**
     * @var list<string> the names asked for, in order
     */
    public array $asked = [];

    /**
     * @param array<string, list<string>> $answers the addresses of each name, the first time it is asked
     * @param array<string, list<string>> $later the addresses of a name every later time it is asked
     */
    public function __construct(private readonly array $answers = [], private readonly array $later = [])
    {
    }

    public function addressesOf(string $host): array
    {
        $before = in_array($host, $this->asked, true);
        $this->asked[] = $host;
        if ($before && isset($this->later[$host])) {
            return $this->later[$host];
        }

        return $this->answers[$host] ?? [];
    }
}
