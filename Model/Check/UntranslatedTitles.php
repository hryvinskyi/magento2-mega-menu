<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewLocaleInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreViewScopeInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;

/**
 * Titles typed for every store view (`*`) and not for a store view written in another language than the default
 * store view: they show there in the default store view's language
 *
 * Only titles typed by hand count; a part that takes its name from a category or a page is named by the catalogue
 * in each language. A warning per such store view, with the number of titles.
 */
class UntranslatedTitles implements MenuCheckInterface
{
    public const CODE = 'untranslated_titles';

    private const TITLES = 't';
    private const EVERY_STORE_VIEW = '*';

    /**
     * @param FindingFactoryInterface $findings
     * @param StoreViewScopeInterface $storeViews
     * @param StoreViewLocaleInterface $locales
     * @param DefaultStoreViewInterface $defaultStoreView
     */
    public function __construct(
        private readonly FindingFactoryInterface $findings,
        private readonly StoreViewScopeInterface $storeViews,
        private readonly StoreViewLocaleInterface $locales,
        private readonly DefaultStoreViewInterface $defaultStoreView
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
        $typed = [];
        foreach ($tree->getIds() as $partId) {
            $titles = $tree->find($partId)?->getValues()->texts(self::TITLES) ?? [];
            if (trim($titles[self::EVERY_STORE_VIEW] ?? '') !== '') {
                $typed[] = $titles;
            }
        }
        $default = $this->languageOf($this->defaultStoreView->defaultStoreId());
        $findings = [];
        foreach ($subject->getStoreIds() as $storeId) {
            if ($this->languageOf($storeId) === $default) {
                continue;
            }
            $code = $this->storeViews->codeOf($storeId);
            $untranslated = count(array_filter(
                $typed,
                static fn (array $titles): bool => trim($titles[$code] ?? '') === ''
            ));
            if ($untranslated > 0) {
                $findings[] = $this->findings->create(
                    self::CODE,
                    FindingTone::Warn,
                    null,
                    $storeId,
                    ['titles' => $untranslated]
                );
            }
        }

        return $findings !== [] ? $findings : [$this->findings->create(self::CODE, FindingTone::Ok)];
    }

    /**
     * The language shared by regional variants of a locale
     *
     * @param int $storeId
     * @return string
     */
    private function languageOf(int $storeId): string
    {
        return explode('_', $this->locales->localeOf($storeId), 2)[0];
    }
}
