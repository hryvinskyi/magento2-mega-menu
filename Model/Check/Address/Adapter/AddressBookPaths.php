<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\PathLookupInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Magento\UrlRewrite\Model\UrlFinderInterface;
use Magento\UrlRewrite\Service\V1\Data\UrlRewrite;

/**
 * Paths in the shop's address book (URL rewrites), redirects included
 *
 * One query finds the paths written as the book has them. The few it does not find are asked for one by one, as the
 * storefront asks: that finds a path written another way, and a product under a category whose address is worked out
 * when it is asked for.
 */
class AddressBookPaths implements PathLookupInterface
{
    /**
     * @param UrlFinderInterface $book
     */
    public function __construct(private readonly UrlFinderInterface $book)
    {
    }

    /**
     * @inheritDoc
     */
    public function getVerdict(): PathVerdict
    {
        return PathVerdict::Answers;
    }

    /**
     * @inheritDoc
     */
    public function among(int $storeId, array $paths): array
    {
        $written = array_map(
            static fn (UrlRewrite $rewrite): string => $rewrite->getRequestPath(),
            $this->book->findAllByData([UrlRewrite::REQUEST_PATH => $paths, UrlRewrite::STORE_ID => $storeId])
        );

        return array_values(array_filter(
            $paths,
            fn (string $path): bool => in_array($path, $written, true) || $this->book->findOneByData([
                UrlRewrite::REQUEST_PATH => $path,
                UrlRewrite::STORE_ID => $storeId,
            ]) !== null
        ));
    }
}
