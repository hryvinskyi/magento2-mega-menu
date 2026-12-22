<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuChecksInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\WrittenMenuChecksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftMenuInterface;

/**
 * Runs the pool of checks over one draft, each over the same subject, then the checks of the written menu, and keeps
 * their findings in that order
 *
 * The pool is the `checks` argument in di.xml: a module adds a check there, and nothing here changes. The draft is
 * written here, once for each store view, and every check of the written menu reads those menus.
 */
class MenuChecks implements MenuChecksInterface
{
    /**
     * @param KeptDraftMenuInterface $menus
     * @param WrittenMenuChecksInterface $written
     * @param array<array-key,MenuCheckInterface> $checks
     */
    public function __construct(
        private readonly KeptDraftMenuInterface $menus,
        private readonly WrittenMenuChecksInterface $written,
        private readonly array $checks = []
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Magento\Framework\Exception\NoSuchEntityException When the menu no longer exists
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function run(CheckSubjectInterface $subject): array
    {
        $findings = [];
        foreach ($this->checks as $check) {
            array_push($findings, ...$check->findings($subject));
        }

        return [...$findings, ...$this->written->run($this->menusOf($subject))];
    }

    /**
     * The kept draft as each store view it is checked for shows it
     *
     * @param CheckSubjectInterface $subject
     * @return list<WrittenMenuInterface> None when the draft is not kept, or no longer
     * @throws \Magento\Framework\Exception\NoSuchEntityException When the menu no longer exists
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    private function menusOf(CheckSubjectInterface $subject): array
    {
        $menus = [];
        foreach ($subject->getStoreIds() as $storeId) {
            $menu = $this->menus->menuOf($subject->getDraftToken(), $subject->getMenuId(), $storeId);
            if ($menu === null) {
                return [];
            }
            $menus[] = $menu;
        }

        return $menus;
    }
}
