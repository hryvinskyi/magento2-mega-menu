<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Log\MenuLogInterface;

/**
 * Records each line of the module's log
 */
class MenuLogFake implements MenuLogInterface
{
    /**
     * @var list<array{what: string, context: array<string, int|string|bool|list<int|string>>}>
     */
    public array $lines = [];

    public function record(string $what, array $context): void
    {
        $this->lines[] = ['what' => $what, 'context' => $context];
    }
}
