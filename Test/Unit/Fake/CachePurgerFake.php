<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurgerInterface;

/**
 * Records each purge and the tags it named
 */
class CachePurgerFake implements CachePurgerInterface
{
    /**
     * @var list<list<string>>
     */
    public array $purges = [];

    /**
     * @var \Throwable|null What every purge fails with
     */
    public ?\Throwable $failure = null;

    public function purge(array $tags): void
    {
        if ($this->failure !== null) {
            throw $this->failure;
        }
        if ($tags !== []) {
            $this->purges[] = $tags;
        }
    }
}
