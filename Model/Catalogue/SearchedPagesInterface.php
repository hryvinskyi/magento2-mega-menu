<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Catalogue;

/**
 * The CMS pages one store view shows, read by title as well as by identifier
 *
 * The wider role of PageReaderInterface: whoever offers pages to be chosen looks them up by their title, while
 * whoever writes a menu reads one page by the identifier a tree holds.
 */
interface SearchedPagesInterface extends PageReaderInterface
{
    /**
     * The pages a store view shows whose title holds the words
     *
     * @param int $storeId
     * @param string $words As a person typed them; the whole of them must stand somewhere in the title
     * @param int $limit The greatest number of pages to answer
     * @return list<PageFactInterface> By identifier, so the same words always answer in one order
     */
    public function named(int $storeId, string $words, int $limit): array;
}
