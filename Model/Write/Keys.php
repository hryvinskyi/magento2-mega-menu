<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Write;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;

/**
 * The key of a written value: unique within the menu and the same from write to write
 *
 * The base of a key is the identifier of the part it was written from, which stays the same across versions; an
 * entry a category group yields adds `:<category ID>`, and a filter link `:<option ID>`. Inside a tab the same parts
 * are written once per tab, so a key there ends in `@<category ID of the tab>`. Element ids and click totals rely on
 * these keys.
 */
class Keys
{
    private const TAB = '@';
    private const MEMBER = ':';

    /**
     * The key of something written from a part
     *
     * @param string $partId
     * @param WriteContextInterface $context
     * @return string
     */
    public function of(string $partId, WriteContextInterface $context): string
    {
        $tab = $context->getTabCategoryId();

        return $tab === null ? $partId : $partId . self::TAB . $tab;
    }

    /**
     * The key of an entry a part yields for a category, such as a category group's
     *
     * @param string $partId
     * @param int $categoryId
     * @param WriteContextInterface $context
     * @return string
     */
    public function ofCategory(string $partId, int $categoryId, WriteContextInterface $context): string
    {
        return $this->of($partId . self::MEMBER . $categoryId, $context);
    }

    /**
     * The key of an entry a part yields for a value of an attribute, such as a filter link's
     *
     * @param string $partId
     * @param int $optionId
     * @param WriteContextInterface $context
     * @return string
     */
    public function ofOption(string $partId, int $optionId, WriteContextInterface $context): string
    {
        return $this->of($partId . self::MEMBER . $optionId, $context);
    }
}
