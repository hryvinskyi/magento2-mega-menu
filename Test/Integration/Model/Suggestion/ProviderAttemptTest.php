<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Generation;
use Hryvinskyi\MegaMenu\Model\Suggestion\Worker;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Menus;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\UtcClockFake;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\AttemptReportingInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderPoolInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Magento\TestFramework\Fixture\Config;
use Magento\TestFramework\Fixture\DbIsolation;
use PHPUnit\Framework\TestCase;

class ProviderAttemptTest extends TestCase
{
    #[DbIsolation(true), Config('hryvinskyi_mega_menu/suggestions/ai', 1)]
    public function testTheLastRequestSurvivesAProviderDecliningOrFailingBeforeSending(): void
    {
        $menu = Menus::stored('attempt-review', 'Requests', [1])->getId();
        $legacy = $this->createStub(ProviderInterface::class);
        $legacy->method('propose')->willReturn([]);
        $provider = new class implements ProviderInterface, AttemptReportingInterface {
            /** @var bool */
            public bool $send = false;
            /** @var bool */
            public bool $fail = false;
            /** @var bool */
            private bool $sent = false;

            public function status(): array
            {
                return ['available' => true, 'model' => 'local', 'budget' => '', 'spent' => ''];
            }

            public function propose(array $context): array
            {
                $this->sent = $this->send;
                if ($this->fail) {
                    throw new \RuntimeException();
                }
                return [];
            }

            public function attempted(): bool
            {
                return $this->sent;
            }
        };
        $first = '2026-03-01 02:00:00';
        $next = '2026-03-02 02:00:00';
        $attempts = [$this->runProvider($menu, $legacy, $first), $this->runProvider($menu, $provider, $next)];
        $provider->fail = true;
        $attempts[] = $this->runProvider($menu, $provider, $next);
        $provider->send = true;
        $attempts[] = $this->runProvider($menu, $provider, $next);
        $provider->fail = false;
        $last = '2026-03-03 02:00:00';
        $attempts[] = $this->runProvider($menu, $provider, $last);
        self::assertSame([$first, $first, $first, $next, $last], $attempts);
    }

    private function runProvider(int $menu, ProviderInterface $provider, string $now): ?string
    {
        $pool = $this->createStub(ProviderPoolInterface::class);
        $pool->method('available')->willReturn($provider);
        $service = Objects::get(SuggestionsInterface::class);
        $service->request($menu);
        $generation = Objects::create(Generation::class, ['providers' => $pool, 'clock' => new UtcClockFake($now)]);
        Objects::create(Worker::class, ['generation' => $generation])->process($menu, 1);
        return $service->review($menu, 1)['askedAt'];
    }
}
