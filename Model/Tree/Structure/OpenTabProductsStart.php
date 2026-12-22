<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Structure;

use Hryvinskyi\MegaMenu\Model\Block\ProductsBlock;
use Hryvinskyi\MegaMenu\Model\Product\Source\ProductSources;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;

/**
 * One column the width of the panel with products of the open tab's category, so every tab shows something of its own
 *
 * The tab names the category already, so the products have no heading. A shop without a source of products starts
 * with the column alone.
 */
class OpenTabProductsStart implements SubmenuStartInterface
{
    private const PRODUCTS = 4;
    private const OPEN_TAB = ['k' => 'tab'];

    /**
     * @param KindDescriptionFactoryInterface $kinds
     * @param ProductSources $sources
     * @param string $source The source the products come from; where no source has the code, the first there is
     */
    public function __construct(
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly ProductSources $sources,
        private readonly string $source = ''
    ) {
    }

    /**
     * @inheritDoc
     */
    public function parts(): array
    {
        $source = $this->sources->preferred($this->source);
        $products = $source === null ? [] : [$this->kinds->startingPart(ProductsBlock::CODE, [
            'src' => $source->getCode(),
            'cat' => self::OPEN_TAB,
            'n' => self::PRODUCTS,
        ])];

        return [$this->kinds->startingPart(ColumnPart::CODE, ['w' => ColumnPart::MAX_WIDTH], $products)];
    }
}
