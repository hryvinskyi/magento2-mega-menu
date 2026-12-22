<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Seed;

use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuSeedInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * A new menu that follows the catalogue
 *
 * Its draft is one category group at the top level: the store view's root category, two levels deep, in the
 * catalogue's order, leaving out categories without products and taking in the categories added later.
 */
class CatalogueSeed implements MenuSeedInterface
{
    public const GROUP_ID = 'catalogue';

    private const CODE = 'catalogue';

    /**
     * The stored document of the draft
     */
    private const DOCUMENT = [
        'v' => 1,
        'kids' => [[
            'id' => self::GROUP_ID,
            'k' => 'cats',
            'root' => ['k' => 'root'],
            'rest' => true,
            'depth' => 2,
            'sort' => 'pos',
            'hideEmpty' => true,
        ]],
    ];

    /**
     * @param TreeParserInterface $parser
     */
    public function __construct(private readonly TreeParserInterface $parser)
    {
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
    public function getLabel(): string
    {
        return (string)__('The catalogue, as the theme shows it');
    }

    /**
     * @inheritDoc
     */
    public function seed(NewMenuInterface $newMenu): TreeInterface
    {
        return $this->parser->parse(json_encode(self::DOCUMENT, JSON_THROW_ON_ERROR));
    }
}
