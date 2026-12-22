<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Write\BarCategories;
use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\ShownSubcategories;
use Hryvinskyi\MegaMenu\Model\Write\WriteContextFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;

class Panels
{
    /**
     * @param StoreViewScopeInterface $views
     * @param WriteContextFactoryInterface $contexts
     * @param BarCategories $bar
     * @param WriteSession $session
     * @param ShownSubcategories $shown
     */
    public function __construct(
        private readonly StoreViewScopeInterface $views,
        private readonly WriteContextFactoryInterface $contexts,
        private readonly BarCategories $bar,
        private readonly WriteSession $session,
        private readonly ShownSubcategories $shown
    ) {
    }

    /**
     * Select complete, flat groups using the campaign base's own bar exclusions.
     *
     * @param TreeInterface $base
     * @param int $store
     * @return array<string,list<int>>
     */
    public function of(TreeInterface $base, int $store): array
    {
        $context = null;
        $members = [];
        foreach ($base->getIds() as $key) {
            $block = $base->find($key);
            if ($block === null || $block->getKind() !== 'cats' || $base->parentOf($key)?->getKind() !== 'col') {
                continue;
            }
            $fields = $block->getValues();
            if ($fields->number('depth', 1) !== 1 || $fields->flag('viewAll') || $fields->has('cond')
                || $fields->has('ov') || $fields->has('hide') || $fields->number('max') !== 0
                || $fields->child('root')->text('k') === 'tab') {
                continue;
            }
            if ($context === null) {
                $context = $this->contexts->context(
                    $store,
                    $this->views->codeOf($store),
                    $this->views->websiteOf($store),
                    null
                );
                $this->session->start($this->bar->of($base->getParts(), $context));
            }
            foreach ($this->shown->of($fields, $context) as $entry) {
                if ($entry->getLeftOutBy() === null) {
                    $members[$key][] = $entry->getCategoryId();
                }
            }
        }
        return $members;
    }
}
