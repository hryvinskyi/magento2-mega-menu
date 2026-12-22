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
 * A request to publish a menu's draft as it is stored
 *
 * A new instance holds nothing. The withData() method returns a populated copy.
 */
class PublishRequest implements PublishRequestInterface
{
    /**
     * @var string
     */
    private string $askedBy = '';

    /**
     * @var string
     */
    private string $askedAt = '';

    /**
     * A copy holding who asked and when
     *
     * @param string $askedBy
     * @param string $askedAt
     * @return self
     */
    public function withData(string $askedBy, string $askedAt): self
    {
        $copy = clone $this;
        $copy->askedBy = $askedBy;
        $copy->askedAt = $askedAt;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getAskedBy(): string
    {
        return $this->askedBy;
    }

    /**
     * @inheritDoc
     */
    public function getAskedAt(): string
    {
        return $this->askedAt;
    }
}
