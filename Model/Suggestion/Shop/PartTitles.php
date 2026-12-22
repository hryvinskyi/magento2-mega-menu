<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Shop;

use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;

/** The title a part shows in a store view, as far as the numbers of a shop can know it */
class PartTitles
{
    /**
     * @param ShownTitle $shown
     */
    public function __construct(private readonly ShownTitle $shown)
    {
    }

    /**
     * Get the title typed for the store view or for all, or the name of the category that is linked
     *
     * @param PartInterface $part
     * @param string $code The store view's code
     * @param array<int,string> $names Category ID → its name
     * @return string '' for a part with no title that is known
     */
    public function of(PartInterface $part, string $code, array $names): string
    {
        $fields = $part->getValues();
        $link = $fields->child('link');

        return $this->shown->of(
            $fields->texts('t'),
            $code,
            $link->text('k') === 'cat' ? $names[$link->number('id')] ?? '' : ''
        );
    }
}
