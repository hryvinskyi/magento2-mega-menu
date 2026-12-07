<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;

/**
 * A stored or imported Design holds something a menu's Design does not have, naming where
 */
class InvalidDesignException extends LocalizedException
{
    /**
     * @param Phrase $phrase What is wrong, for a log or a console
     * @param string $path The place of the fault inside the Design, such as `from.a`
     * @param \Exception|null $cause
     * @param int $code
     */
    public function __construct(
        Phrase $phrase,
        private readonly string $path,
        ?\Exception $cause = null,
        int $code = 0
    ) {
        parent::__construct($phrase, $cause, $code);
    }

    /**
     * Get the place of the fault inside the Design
     *
     * @return string
     */
    public function getPath(): string
    {
        return $this->path;
    }
}
