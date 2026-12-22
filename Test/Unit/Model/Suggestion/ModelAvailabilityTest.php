<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewNameInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Answers;
use Hryvinskyi\MegaMenu\Model\Suggestion\ProviderPool;
use Hryvinskyi\MegaMenu\Model\Suggestion\Queue;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewStore;
use Hryvinskyi\MegaMenu\Model\Suggestion\ReviewText;
use Hryvinskyi\MegaMenu\Model\Suggestion\Settings;
use Hryvinskyi\MegaMenu\Model\Suggestion\Snapshot;
use Hryvinskyi\MegaMenu\Model\Suggestion\Suggestions;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;
use PHPUnit\Framework\TestCase;

class ModelAvailabilityTest extends TestCase
{
    public function testAModelWhoseMonthlyBudgetIsSpentStaysSetUpAndIsNotOffered(): void
    {
        $status = ['available' => true, 'model' => 'a-model', 'budget' => '$2.00', 'spent' => '$2.00'];

        self::assertSame(
            [[true, true], [true, false]],
            [$this->answers($status + ['exhausted' => false]), $this->answers($status + ['exhausted' => true])]
        );
    }

    /**
     * @param array{available:bool,model:string,budget:string,spent:string,exhausted:bool} $status
     * @return array{bool,bool} Whether it is set up, and whether it may be asked
     */
    private function answers(array $status): array
    {
        $provider = $this->createStub(ProviderInterface::class);
        $provider->method('status')->willReturn($status);
        $settings = $this->createStub(Settings::class);
        $settings->method('ai')->willReturn(true);
        $suggestions = new Suggestions(
            $settings,
            new ProviderPool([$provider]),
            $this->createStub(Queue::class),
            $this->createStub(ReviewStore::class),
            $this->createStub(ReviewText::class),
            $this->createStub(Snapshot::class),
            $this->createStub(Answers::class),
            $this->createStub(StoreViewNameInterface::class)
        );

        return [$suggestions->status()['available'], $suggestions->modelAvailable()];
    }
}
