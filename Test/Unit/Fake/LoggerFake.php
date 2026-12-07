<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Psr\Log\AbstractLogger;

/**
 * The platform's log, keeping every line written to it
 */
class LoggerFake extends AbstractLogger
{
    /**
     * @var list<array{level: mixed, message: string, context: array<array-key, mixed>}>
     */
    public array $entries = [];

    /**
     * @param mixed $level
     * @param string|\Stringable $message
     * @param array<array-key, mixed> $context
     * @return void
     */
    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->entries[] = ['level' => $level, 'message' => (string)$message, 'context' => $context];
    }
}
