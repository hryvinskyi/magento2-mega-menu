<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Search;

use Hryvinskyi\Clock\Api\StoreClocksInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Suggestion\Settings;
use Hryvinskyi\MegaMenuApi\Api\Config\MenuSwitchInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SearchRecorderInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SearchSwitchInterface;

/**
 * Counts a search while suggestions are switched on
 *
 * A store view takes a limited number of different terms a day, so nobody can fill the shop's database by searching.
 * The limit is looked at only when a term needs a row of its own.
 */
class SearchRecorder implements SearchRecorderInterface, SearchSwitchInterface
{
    private const MOST_ROWS_A_DAY = 5000;

    /**
     * @param Settings $settings
     * @param MenuSwitchInterface $menus
     * @param KeptTerm $kept
     * @param PageCategoriesInterface $pages
     * @param OriginCategory $origins
     * @param SearchTermsInterface $terms
     * @param StoreClocksInterface $clocks
     */
    public function __construct(
        private readonly Settings $settings,
        private readonly MenuSwitchInterface $menus,
        private readonly KeptTerm $kept,
        private readonly PageCategoriesInterface $pages,
        private readonly OriginCategory $origins,
        private readonly SearchTermsInterface $terms,
        private readonly StoreClocksInterface $clocks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function isOn(int $storeId): bool
    {
        return $this->settings->enabled() && $this->menus->isEnabled($storeId);
    }

    /**
     * @inheritDoc
     */
    public function record(int $storeId, string $term, string $from): bool
    {
        $kept = $this->isOn($storeId) ? $this->kept->of($term) : null;
        if ($kept === null) {
            return false;
        }
        $origin = $this->origins->of($this->pages->pathsOf($storeId, $from));
        $day = $this->clocks->forStore($storeId)->now()->format('Y-m-d');
        if ($this->terms->add($storeId, $day, $kept, $origin)) {
            return true;
        }
        if ($this->terms->rowsOn($storeId, $day) >= self::MOST_ROWS_A_DAY) {
            return false;
        }
        $this->terms->start($storeId, $day, $kept, $origin);

        return true;
    }
}
