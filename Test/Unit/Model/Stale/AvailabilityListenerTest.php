<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Stale;

use Hryvinskyi\CategoryAvailability\Api\Data\AvailabilityChangeInterface;
use Hryvinskyi\CategoryAvailability\Api\Data\ChangeKind;
use Hryvinskyi\MegaMenu\Model\Stale\AvailabilityListener;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StaleMarksFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Only a category that became empty or stopped being empty makes the menus stale; a change of its figures alone
 * leaves them as they were written
 */
class AvailabilityListenerTest extends TestCase
{
    /**
     * @return array<string, array{ChangeKind, array<string, int>}>
     */
    public static function kinds(): array
    {
        return [
            'became empty' => [ChangeKind::BecameEmpty, ['availability' => 1]],
            'became available' => [ChangeKind::BecameAvailable, ['availability' => 1]],
            'only its figures changed' => [ChangeKind::FiguresChanged, []],
        ];
    }

    /**
     * @param array<string, int> $marks
     */
    #[DataProvider('kinds')]
    public function testTheMenusAreMarkedStaleOnlyWhenACategoryChangedBetweenEmptyAndNot(
        ChangeKind $kind,
        array $marks
    ): void {
        $change = $this->createStub(AvailabilityChangeInterface::class);
        $change->method('getKind')->willReturn($kind);
        $stale = new StaleMarksFake();

        (new AvailabilityListener($stale))->onAvailabilityChanged([$change]);

        self::assertSame($marks, $stale->marks);
    }
}
