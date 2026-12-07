<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\CmsBlockReaderInterface;

/**
 * The enabled CMS blocks of every store view, by identifier, as a test sets them
 */
class CmsBlockReaderFake implements CmsBlockReaderInterface
{
    /**
     * @var array<string, int> identifier → row ID of the enabled block
     */
    public array $blocks = [];

    public function idOf(int $storeId, string $identifier): ?int
    {
        return $this->blocks[$identifier] ?? null;
    }
}
