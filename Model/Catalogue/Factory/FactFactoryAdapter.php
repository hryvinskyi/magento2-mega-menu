<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue\Factory;

use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValueFactFactory;
use Hryvinskyi\MegaMenu\Model\Catalogue\AttributeValueFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactFactory;
use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\FactFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageFactFactory;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageFactInterface;

/**
 * Delegates to the generated factories of the facts
 *
 * Every argument is a scalar: a name or an address read from the catalogue never reaches the generated factory
 * inside an array, where a nested `instance` or `argument` key would be read as wiring.
 */
class FactFactoryAdapter implements FactFactoryInterface
{
    /**
     * @param CategoryFactFactory $categories
     * @param PageFactFactory $pages
     * @param AttributeValueFactFactory $values
     */
    public function __construct(
        private readonly CategoryFactFactory $categories,
        private readonly PageFactFactory $pages,
        private readonly AttributeValueFactFactory $values
    ) {
    }

    /**
     * @inheritDoc
     */
    public function category(
        int $id,
        int $parentId,
        string $name,
        string $url,
        bool $active,
        bool $inMenu,
        string $image
    ): CategoryFactInterface {
        return $this->categories->create([
            'id' => $id,
            'parentId' => $parentId,
            'name' => $name,
            'url' => $url,
            'active' => $active,
            'inMenu' => $inMenu,
            'image' => $image,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function page(string $identifier, string $title, string $url, bool $active): PageFactInterface
    {
        return $this->pages->create([
            'identifier' => $identifier,
            'title' => $title,
            'url' => $url,
            'active' => $active,
        ]);
    }

    /**
     * @inheritDoc
     */
    public function attributeValue(
        int $optionId,
        string $label,
        int $count,
        string $swatch
    ): AttributeValueFactInterface {
        return $this->values->create([
            'optionId' => $optionId,
            'label' => $label,
            'count' => $count,
            'swatch' => $swatch,
        ]);
    }
}
