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
 * A new menu that starts from nothing: its draft has no part
 */
class EmptySeed implements MenuSeedInterface
{
    private const CODE = 'empty';
    private const DOCUMENT = '{"v":1,"kids":[]}';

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
        return (string)__('Nothing');
    }

    /**
     * @inheritDoc
     */
    public function seed(NewMenuInterface $newMenu): TreeInterface
    {
        return $this->parser->parse(self::DOCUMENT);
    }
}
