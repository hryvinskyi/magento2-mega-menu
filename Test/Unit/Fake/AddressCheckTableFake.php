<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheck;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheckStoreInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;

/**
 * The table of checked addresses, held in memory
 */
class AddressCheckTableFake implements AddressCheckStoreInterface
{
    /**
     * @var array<string, AddressCheck>
     */
    private array $rows = [];

    /**
     * @param array<string, string> $checkedAt when each address the table holds before the test was checked
     */
    public function __construct(array $checkedAt = [])
    {
        foreach ($checkedAt as $url => $instant) {
            $this->rows[$url] = new AddressCheck($url, $instant, AddressOutcome::Ok, 200);
        }
    }

    public function checksOf(array $urls): array
    {
        return array_intersect_key($this->rows, array_flip($urls));
    }

    public function record(string $url, AddressAnswer $answer, string $checkedAt): void
    {
        $this->rows[$url] = new AddressCheck($url, $checkedAt, $answer->getOutcome(), $answer->getStatusCode());
    }

    public function keepOnly(array $urls): void
    {
        $this->rows = array_intersect_key($this->rows, array_flip($urls));
    }

    /**
     * Every row: the address → when it was checked, the outcome and the status code
     *
     * @return array<string, array{string, string, int|null}>
     */
    public function dump(): array
    {
        return array_map(
            static fn (AddressCheck $check): array => [
                $check->getCheckedAt(),
                $check->getOutcome()->value,
                $check->getStatusCode(),
            ],
            $this->rows
        );
    }
}
