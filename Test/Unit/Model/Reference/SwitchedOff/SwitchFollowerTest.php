<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Reference\SwitchedOff;

use Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff\SwitchFollower;
use Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff\SwitchedOffRecordInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The moment a thing was switched off is the moment of the save that did it: a later save of the thing, still off,
 * leaves it, and the thing switched on again has none
 */
class SwitchFollowerTest extends TestCase
{
    /**
     * @return array<string, array{bool|null, bool|null, list<string>}>
     */
    public static function saves(): array
    {
        return [
            'switched off' => [true, false, ['noted cms care 1,2']],
            'saved again while it is off' => [false, false, []],
            'switched on again' => [false, true, ['forgotten cms care 1,2']],
            'left to the value of every store view again' => [false, null, ['forgotten cms care 1,2']],
            'saved while it is on' => [true, true, []],
            'a new thing nobody ever saw' => [null, false, []],
            'a new thing in the place of one that was off' => [null, true, ['forgotten cms care 1,2']],
        ];
    }

    /**
     * @param list<string> $expected
     */
    #[DataProvider('saves')]
    public function testOnlyTheSaveThatSwitchesAThingOffIsItsMoment(?bool $was, ?bool $is, array $expected): void
    {
        $record = new class implements SwitchedOffRecordInterface {
            /**
             * @var list<string>
             */
            public array $kept = [];

            public function note(string $kind, string $reference, array $storeIds): void
            {
                $this->kept[] = 'noted ' . $kind . ' ' . $reference . ' ' . implode(',', $storeIds);
            }

            public function forget(string $kind, string $reference, array $storeIds): void
            {
                $this->kept[] = 'forgotten ' . $kind . ' ' . $reference . ' ' . implode(',', $storeIds);
            }
        };

        (new SwitchFollower($record))->saved('cms', 'care', [1, 2], $was, $is);

        self::assertSame($expected, $record->kept);
    }
}
