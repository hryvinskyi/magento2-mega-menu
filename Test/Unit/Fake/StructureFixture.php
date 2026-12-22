<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartPlaces;
use Hryvinskyi\MegaMenu\Model\Suggestion\Shop\PartTitles;
use Hryvinskyi\MegaMenu\Model\Suggestion\Structure;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;

/** The builder of groups as the container wires it */
class StructureFixture
{
    public static function structure(): Structure
    {
        return new Structure(new PartPlaces(), new PartTitles(new ShownTitle()));
    }
}
