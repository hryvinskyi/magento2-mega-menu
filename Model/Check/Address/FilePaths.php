<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * Paths that lead to a file or to something the shop's pages are not served by, so only a visit can tell about them
 *
 * A path leads to a file when it ends in an extension no page of a shop has.
 */
class FilePaths implements PathLookupInterface
{
    private const EXTENSION = '~\.([a-z0-9]{1,8})$~i';

    /**
     * @param array<string,bool> $pageExtensions The extensions pages of the shop may end in, in lower case
     * @param array<string,bool> $folders The first parts of paths that are not served by the shop's pages
     */
    public function __construct(
        private readonly array $pageExtensions = [],
        private readonly array $folders = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getVerdict(): PathVerdict
    {
        return PathVerdict::Undecided;
    }

    /**
     * @inheritDoc
     */
    public function among(int $storeId, array $paths): array
    {
        return array_values(array_filter($paths, $this->isFile(...)));
    }

    /**
     * Whether a path leads to something other than a page
     *
     * @param string $path
     * @return bool
     */
    private function isFile(string $path): bool
    {
        if ($this->folders[strstr($path . '/', '/', true)] ?? false) {
            return true;
        }

        return preg_match(self::EXTENSION, $path, $match) === 1
            && !($this->pageExtensions[strtolower($match[1])] ?? false);
    }
}
