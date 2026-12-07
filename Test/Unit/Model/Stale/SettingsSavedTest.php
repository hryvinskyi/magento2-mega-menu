<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Stale;

use Hryvinskyi\MegaMenu\Model\Cache\MenuCacheTags;
use Hryvinskyi\MegaMenu\Model\Stale\Settings\DependedSettingsSaved;
use Hryvinskyi\MegaMenu\Model\Stale\Settings\OwnSettingsSaved;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\CachePurgerFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StaleMarksFake;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\StoreViewsFake;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Saved settings make the menus stale when a value changed; the module's own settings also purge at once the pages
 * of the store views of the scope they were saved for, since they decide whether a menu is printed at all
 *
 * The shop has store view 1 in website 1, and store views 2 and 3 in website 2.
 */
class SettingsSavedTest extends TestCase
{
    private const CHANGED = ['hryvinskyi_mega_menu/general/enabled'];

    /**
     * @return array<string, array{int|null, int|null, list<string>}>
     */
    public static function scopes(): array
    {
        return [
            'a store view' => [null, 3, ['mgm_h_3']],
            'a website' => [2, null, ['mgm_h_2', 'mgm_h_3']],
            'the default scope' => [null, null, ['mgm_h_1', 'mgm_h_2', 'mgm_h_3']],
        ];
    }

    /**
     * @param list<string> $purged
     */
    #[DataProvider('scopes')]
    public function testTheModulesOwnSettingsPurgeThePagesOfTheStoreViewsOfTheirScopeAndMarkTheMenusStale(
        ?int $websiteId,
        ?int $storeId,
        array $purged
    ): void {
        $marks = new StaleMarksFake();
        $purger = new CachePurgerFake();

        $this->own($marks, $purger)->saved($websiteId, $storeId, self::CHANGED);

        self::assertSame([[$purged], ['settings' => 1]], [$purger->purges, $marks->marks]);
    }

    public function testTheModulesOwnSettingsSavedWithNoValueChangedPurgeNothingAndMarkNothing(): void
    {
        $marks = new StaleMarksFake();
        $purger = new CachePurgerFake();

        $this->own($marks, $purger)->saved(2, null, []);

        self::assertSame([[], []], [$purger->purges, $marks->marks]);
    }

    public function testSettingsTheMenusDependOnMarkThemStaleOnlyWhenAValueChanged(): void
    {
        $unchanged = new StaleMarksFake();
        $changed = new StaleMarksFake();

        (new DependedSettingsSaved($unchanged))->saved(null, null, []);
        (new DependedSettingsSaved($changed))->saved(null, null, ['catalog/seo/category_url_suffix']);

        self::assertSame([[], ['settings' => 1]], [$unchanged->marks, $changed->marks]);
    }

    private function own(StaleMarksFake $marks, CachePurgerFake $purger): OwnSettingsSaved
    {
        return new OwnSettingsSaved(
            $marks,
            $purger,
            new MenuCacheTags(),
            new StoreViewsFake('default', 1, 'en_US', [1, 2, 3], [2 => 2, 3 => 2])
        );
    }
}
