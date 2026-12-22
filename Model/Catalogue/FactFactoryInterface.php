<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * Creates the facts the readers answer with; each method creates one object from its arguments and computes nothing
 */
interface FactFactoryInterface
{
    /**
     * A category as one store view shows it
     *
     * @param int $id
     * @param int $parentId
     * @param string $name
     * @param string $url
     * @param bool $active
     * @param bool $inMenu
     * @param string $image the picture's path in the media folder; '' when it has none
     * @return CategoryFactInterface
     */
    public function category(
        int $id,
        int $parentId,
        string $name,
        string $url,
        bool $active,
        bool $inMenu,
        string $image
    ): CategoryFactInterface;

    /**
     * A CMS page of one store view, switched on or not
     *
     * @param string $identifier
     * @param string $title
     * @param string $url
     * @param bool $active
     * @return PageFactInterface
     */
    public function page(string $identifier, string $title, string $url, bool $active): PageFactInterface;

    /**
     * A value of an attribute that listed products have
     *
     * @param int $optionId
     * @param string $label
     * @param int $count
     * @param string $swatch
     * @return AttributeValueFactInterface
     */
    public function attributeValue(
        int $optionId,
        string $label,
        int $count,
        string $swatch
    ): AttributeValueFactInterface;
}
