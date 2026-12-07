<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Reference;

use Hryvinskyi\MegaMenu\Model\Reference\LinkKinds;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use PHPUnit\Framework\TestCase;

/**
 * The shop's six kinds of reference reach the pool the tree, the writer and the export read
 */
class LinkKindsTest extends TestCase
{
    public function testEveryKindOfReferenceATreeHoldsIsRegisteredUnderItsCode(): void
    {
        $kinds = Objects::get(LinkKinds::class);
        $codes = ['cat', 'cms', 'url', 'none', 'root', 'tab'];

        self::assertSame($codes, array_values(array_filter($codes, $kinds->has(...))));
    }
}
