<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Log;

use Hryvinskyi\MegaMenuApi\Api\Config\MenuLoggingInterface;
use Psr\Log\LoggerInterface;

/**
 * Writes the module's log through a logger of its own, whose file is `var/log/mega_menu.log`
 */
class MenuLog implements MenuLogInterface
{
    /**
     * @param LoggerInterface $logger The module's own logger
     * @param MenuLoggingInterface $config
     */
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly MenuLoggingInterface $config
    ) {
    }

    /**
     * @inheritDoc
     */
    public function record(string $what, array $context): void
    {
        if (!$this->config->isLogEnabled()) {
            return;
        }
        $this->logger->info($what, $context);
    }
}
