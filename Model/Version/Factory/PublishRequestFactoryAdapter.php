<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Version\Factory;

use Hryvinskyi\MegaMenu\Model\Version\PublishRequestFactory;
use Hryvinskyi\MegaMenu\Model\Version\PublishRequestFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\PublishRequestInterface;

/**
 * Delegates to the generated factory of requests to publish; the value is filled after it is made
 */
class PublishRequestFactoryAdapter implements PublishRequestFactoryInterface
{
    /**
     * @param PublishRequestFactory $generated
     */
    public function __construct(private readonly PublishRequestFactory $generated)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(string $askedBy, string $askedAt): PublishRequestInterface
    {
        return $this->generated->create()->withData($askedBy, $askedAt);
    }
}
