<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version;

use Hryvinskyi\MegaMenuApi\Api\Data\Version\PublishRequestInterface;

/**
 * Makes requests to publish
 */
interface PublishRequestFactoryInterface
{
    /**
     * A request to publish
     *
     * @param string $askedBy
     * @param string $askedAt In UTC, `Y-m-d H:i:s`
     * @return PublishRequestInterface
     */
    public function create(string $askedBy, string $askedAt): PublishRequestInterface;
}
