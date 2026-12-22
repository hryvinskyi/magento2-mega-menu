<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\AddressProbeInterface;

/**
 * A probe that answers each address as a test says, an address it was told nothing of with 200, and may take time
 */
class AddressProbeFake implements AddressProbeInterface
{
    /**
     * @var list<string> the addresses probed, in order
     */
    public array $probed = [];

    /**
     * @param array<string, AddressAnswer> $answers
     * @param StopwatchFake|null $stopwatch moved by every probe
     * @param float $takes how long each probe takes on the stopwatch
     */
    public function __construct(
        private readonly array $answers = [],
        private readonly ?StopwatchFake $stopwatch = null,
        private readonly float $takes = 0.0
    ) {
    }

    public function probe(string $url): AddressAnswer
    {
        $this->probed[] = $url;
        $this->stopwatch?->advance($this->takes);

        return $this->answers[$url] ?? new AddressAnswer(AddressOutcome::Ok, 200);
    }
}
