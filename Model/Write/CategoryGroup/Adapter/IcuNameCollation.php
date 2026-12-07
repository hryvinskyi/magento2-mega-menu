<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\Adapter;

use Hryvinskyi\MegaMenu\Model\Write\CategoryGroup\NameCollationInterface;

/**
 * Compares names with the ICU collation of a locale
 *
 * The strength is secondary, so letters and accents decide and case does not; numeric collation reads a run of
 * digits as one number, so "Size 2" comes before "Size 10". A locale ICU cannot read, and no locale at all, take the
 * root order rather than the server's default locale. A collator is created once per locale and kept: its order
 * depends on nothing but the locale.
 */
class IcuNameCollation implements NameCollationInterface
{
    private const ROOT = 'root';

    /**
     * @var array<string, \Collator>
     */
    private array $collators = [];

    /**
     * @param \CollatorFactory $collatorFactory
     */
    public function __construct(private readonly \CollatorFactory $collatorFactory)
    {
    }

    /**
     * @inheritDoc
     */
    public function compare(string $first, string $second, string $locale): int
    {
        $compared = $this->collatorOf($locale)->compare($first, $second);

        return is_int($compared) ? $compared : strcmp($first, $second);
    }

    /**
     * The collator of a locale, created the first time it is asked for
     *
     * @param string $locale
     * @return \Collator
     */
    private function collatorOf(string $locale): \Collator
    {
        return $this->collators[$locale] ??= $this->configured($this->created($locale));
    }

    /**
     * A collator of the locale, or of the root order when ICU cannot read the locale
     *
     * @param string $locale
     * @return \Collator
     */
    private function created(string $locale): \Collator
    {
        if ($locale === '') {
            return $this->collatorFactory->create(['locale' => self::ROOT]);
        }
        try {
            return $this->collatorFactory->create(['locale' => $locale]);
        } catch (\IntlException | \ValueError) {
            return $this->collatorFactory->create(['locale' => self::ROOT]);
        }
    }

    /**
     * The collator, set to ignore case and to read numbers by their value
     *
     * @param \Collator $collator
     * @return \Collator
     */
    private function configured(\Collator $collator): \Collator
    {
        $collator->setStrength(\Collator::SECONDARY);
        $collator->setAttribute(\Collator::NUMERIC_COLLATION, \Collator::ON);

        return $collator;
    }
}
