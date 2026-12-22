<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;

/**
 * A part that shows a picture of its own (an `img` field) with no words for it in a store view: a screen reader has
 * nothing to read for the picture there, and the link around it has no name
 *
 * The words a store view shows are those the storefront shows: its own, else the ones typed for every store view.
 * An error for each part, for all store views checked or for each one without the words.
 */
class PictureWithoutAlt implements MenuCheckInterface
{
    public const CODE = 'picture_without_alt';

    private const PICTURE = 'img';
    private const WORDS = 'alt';

    /**
     * @param FindingFactoryInterface $findings
     * @param StoreViewScopeInterface $storeViews
     * @param ShownTitle $titles
     * @param StoreSpread $spread
     */
    public function __construct(
        private readonly FindingFactoryInterface $findings,
        private readonly StoreViewScopeInterface $storeViews,
        private readonly ShownTitle $titles,
        private readonly StoreSpread $spread
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function findings(CheckSubjectInterface $subject): array
    {
        $tree = $subject->getContent()->getTree();
        $storeIds = $subject->getStoreIds();
        $codes = array_map(fn (int $storeId): string => $this->storeViews->codeOf($storeId), $storeIds);
        $findings = [];
        foreach ($tree->getIds() as $partId) {
            $values = $tree->find($partId)?->getValues();
            if ($values === null || !$values->has(self::PICTURE)) {
                continue;
            }
            $words = $values->texts(self::WORDS);
            $without = [];
            foreach ($storeIds as $index => $storeId) {
                if ($this->titles->of($words, $codes[$index], '') === '') {
                    $without[] = $storeId;
                }
            }
            foreach ($this->spread->of($without, $storeIds) as $storeId) {
                $findings[] = $this->findings->create(self::CODE, FindingTone::Error, $partId, $storeId);
            }
        }

        return $findings !== [] ? $findings : [$this->findings->create(self::CODE, FindingTone::Ok)];
    }
}
