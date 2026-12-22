<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTarget;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopClientInterface;

/**
 * A client that answers each request from a script, records where each one was sent, and may take time doing it
 *
 * A request the script has no answer for gets no answer, as a host that does not reply.
 */
class HopClientFake implements HopClientInterface
{
    /**
     * @var list<array{method: string, url: string, host: string, port: int, address: string, seconds: float}>
     */
    public array $requests = [];

    /**
     * @param array<string, array{int, string}> $answers `<method> <url>` → status and Location
     * @param StopwatchFake|null $stopwatch moved by every request
     * @param float $takes how long each request takes on the stopwatch
     */
    public function __construct(
        private readonly array $answers = [],
        private readonly ?StopwatchFake $stopwatch = null,
        private readonly float $takes = 0.0
    ) {
    }

    public function request(string $method, CheckedTarget $target, float $seconds): HopAnswer
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $target->getUrl(),
            'host' => $target->getHost(),
            'port' => $target->getPort(),
            'address' => $target->getAddress(),
            'seconds' => $seconds,
        ];
        $this->stopwatch?->advance($this->takes);
        [$status, $location] = $this->answers[$method . ' ' . $target->getUrl()] ?? [0, ''];

        return new HopAnswer($status, $location);
    }

    /**
     * The addresses requested, as `<method> <url>`
     *
     * @return list<string>
     */
    public function asked(): array
    {
        return array_map(
            static fn (array $request): string => $request['method'] . ' ' . $request['url'],
            $this->requests
        );
    }
}
