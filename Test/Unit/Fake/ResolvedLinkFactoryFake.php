<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLink;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Written\WrittenLink;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;

/**
 * Builds the module's own resolved links, as the generated factories do in the shop
 */
class ResolvedLinkFactoryFake implements ResolvedLinkFactoryInterface
{
    public function link(string $url, bool $external, string $target): WrittenLinkInterface
    {
        return new WrittenLink($url, $external, $target);
    }

    public function resolved(
        bool $available,
        ?WrittenLinkInterface $link,
        string $name,
        ?int $categoryId
    ): ResolvedLinkInterface {
        return new ResolvedLink($available, $link, $name, $categoryId);
    }
}
