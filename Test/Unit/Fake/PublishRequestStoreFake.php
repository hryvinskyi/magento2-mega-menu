<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Version\PublishRequest;
use Hryvinskyi\MegaMenu\Model\Version\PublishRequestStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\PublishRequestInterface;

/**
 * The requests to publish held in memory, one for each menu
 */
class PublishRequestStoreFake implements PublishRequestStoreInterface
{
    /**
     * @var array<int, array{string, string}> who asked and when, by the menu's id
     */
    public array $requests = [];

    public function of(int $menuId): ?PublishRequestInterface
    {
        $request = $this->requests[$menuId] ?? null;

        return $request === null ? null : (new PublishRequest())->withData(...$request);
    }

    public function insert(int $menuId, string $askedBy, string $askedAt): void
    {
        $this->requests[$menuId] = [$askedBy, $askedAt];
    }

    public function remove(int $menuId): void
    {
        unset($this->requests[$menuId]);
    }
}
