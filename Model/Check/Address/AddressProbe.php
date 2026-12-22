<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Check\AddressProbeInterface;

/**
 * Requests an address the way a visitor's click would reach it, and tells what came of it
 *
 * Each hop is asked with HEAD, and with GET only when HEAD is refused as not allowed (405) or not implemented (501).
 * A redirect is followed here, never by the HTTP client, so every address it names passes the address policy before
 * it is requested and is connected to at the network address its check found; at most three are followed.
 *
 * Outcomes:
 * - a 2xx answer is `ok`;
 * - any other answer, a redirect that names no address included, is `dead`;
 * - no answer, a fourth redirect, or a request that would start after the deadline is `unreachable`;
 * - an address the policy refuses, the first or one a redirect names, is `refused`, without a request to it.
 *
 * The whole address, every hop and every request of a hop, has one deadline of five seconds; each request is given
 * what is left of it.
 */
class AddressProbe implements AddressProbeInterface
{
    private const DEADLINE_SECONDS = 5.0;
    private const MAX_REDIRECTS = 3;
    private const HEAD_REFUSED = [405, 501];

    /**
     * @param AddressPolicy $policy
     * @param HopClientInterface $client
     * @param StopwatchInterface $stopwatch
     * @param AddressValueFactoryInterface $values
     */
    public function __construct(
        private readonly AddressPolicy $policy,
        private readonly HopClientInterface $client,
        private readonly StopwatchInterface $stopwatch,
        private readonly AddressValueFactoryInterface $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function probe(string $url): AddressAnswer
    {
        $deadline = $this->stopwatch->seconds() + self::DEADLINE_SECONDS;
        for ($redirects = 0; $redirects <= self::MAX_REDIRECTS; $redirects++) {
            $target = $this->policy->targetOf($url);
            if ($target === null) {
                return $this->values->answer(AddressOutcome::Refused, null);
            }
            $answer = $this->hop($target, $deadline);
            if ($answer === null || $answer->getStatus() === 0) {
                return $this->values->answer(AddressOutcome::Unreachable, null);
            }
            $status = $answer->getStatus();
            if ($status < 300 || $status >= 400 || $answer->getLocation() === '') {
                return $this->values->answer($this->outcomeOf($status), $status);
            }
            $url = $this->next($target->getUrl(), $answer->getLocation());
        }

        return $this->values->answer(AddressOutcome::Unreachable, null);
    }

    /**
     * Ask one address: HEAD, then GET when HEAD is refused
     *
     * @param CheckedTarget $target
     * @param float $deadline
     * @return HopAnswer|null Null when the deadline came before a request could start
     */
    private function hop(CheckedTarget $target, float $deadline): ?HopAnswer
    {
        $answer = $this->request(HopClientInterface::METHOD_HEAD, $target, $deadline);
        if ($answer === null || !in_array($answer->getStatus(), self::HEAD_REFUSED, true)) {
            return $answer;
        }

        return $this->request(HopClientInterface::METHOD_GET, $target, $deadline);
    }

    /**
     * Send one request with what is left of the deadline
     *
     * @param string $method
     * @param CheckedTarget $target
     * @param float $deadline
     * @return HopAnswer|null Null when nothing is left
     */
    private function request(string $method, CheckedTarget $target, float $deadline): ?HopAnswer
    {
        $left = $deadline - $this->stopwatch->seconds();

        return $left > 0 ? $this->client->request($method, $target, $left) : null;
    }

    /**
     * The outcome of a final answer
     *
     * @param int $status
     * @return AddressOutcome
     */
    private function outcomeOf(int $status): AddressOutcome
    {
        return $status >= 200 && $status < 300 ? AddressOutcome::Ok : AddressOutcome::Dead;
    }

    /**
     * The address a redirect names, seen from the address that answered
     *
     * @param string $from
     * @param string $location
     * @return string
     */
    private function next(string $from, string $location): string
    {
        if (preg_match('~^[a-z][a-z0-9+.\-]*:~i', $location) === 1) {
            return $location;
        }
        $parts = parse_url($from);
        if (!is_array($parts)) {
            return $location;
        }
        $scheme = $parts['scheme'] ?? '';
        if (str_starts_with($location, '//')) {
            return $scheme . ':' . $location;
        }
        $origin = $scheme . '://' . ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '');
        $path = $parts['path'] ?? '/';
        if (str_starts_with($location, '/')) {
            return $origin . $location;
        }
        if (str_starts_with($location, '?')) {
            return $origin . $path . $location;
        }

        return $origin . substr($path, 0, (int)strrpos($path, '/') + 1) . $location;
    }
}
