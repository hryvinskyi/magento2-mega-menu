<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Log;

/**
 * The module's own log of what changed what a storefront shows: publishing, switching, the tags cleaned
 */
interface MenuLogInterface
{
    /**
     * Write one line, while the shop's setting asks for the log; otherwise nothing
     *
     * @param string $what What happened
     * @param array<string,int|string|bool|list<int|string>> $context The facts that go with it
     * @return void
     */
    public function record(string $what, array $context): void;
}
