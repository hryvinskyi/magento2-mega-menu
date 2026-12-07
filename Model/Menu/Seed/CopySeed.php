<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu\Seed;

use Hryvinskyi\MegaMenu\Model\Menu\CopiedTree;
use Hryvinskyi\MegaMenuApi\Api\Data\NewMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\MenuRefusal;
use Hryvinskyi\MegaMenuApi\Api\MenuSeedInterface;

/**
 * A new menu that starts as a copy of the menu the request names: the tree live now, or its draft when it was never
 * published
 */
class CopySeed implements MenuSeedInterface
{
    private const CODE = 'copy';

    /**
     * @param CopiedTree $copies
     */
    public function __construct(private readonly CopiedTree $copies)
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
        return (string)__('A copy of a menu');
    }

    /**
     * @inheritDoc
     *
     * @throws MenuRefusedException With the reason "unknown source" when the request names no menu, or one that does
     *     not exist
     */
    public function seed(NewMenuInterface $newMenu): TreeInterface
    {
        $source = $newMenu->getCopyOf();
        if ($source === null) {
            throw new MenuRefusedException(__('Name the menu to copy.'), MenuRefusal::UnknownSource);
        }

        return $this->copies->of($source);
    }
}
