<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference;

use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkSearchInterface;

/**
 * Looks for everything a menu can link to by asking each kind of reference that can search
 *
 * The kinds are asked in the order they are registered and each answers in an order of its own, so the same words
 * always answer in the same order and a page of them means something. Each kind is asked for everything up to the
 * end of the page wanted and one match more, which is what tells the asker that another page follows without
 * anything counting the catalogue. Words that hold nothing are no search at all: nothing is asked of the shop.
 */
class ReferenceSearch implements LinkSearchInterface
{
    /**
     * @param SearchedReferencesInterface $kinds
     * @param SearchFactoryInterface $searches
     */
    public function __construct(
        private readonly SearchedReferencesInterface $kinds,
        private readonly SearchFactoryInterface $searches
    ) {
    }

    /**
     * @inheritDoc
     */
    public function find(string $words, int $storeId, int $page, int $perPage): ReferenceMatchesInterface
    {
        if ($page < self::FIRST_PAGE) {
            throw new \InvalidArgumentException(
                sprintf('A search starts at page %d, not %d.', self::FIRST_PAGE, $page)
            );
        }
        if ($perPage < 1) {
            throw new \InvalidArgumentException(
                sprintf('A page of a search holds at least one match, not %d.', $perPage)
            );
        }
        if (trim($words) === '') {
            return $this->searches->matches([], false);
        }

        $skipped = ($page - self::FIRST_PAGE) * $perPage;
        $found = $this->found($words, $storeId, $skipped + $perPage + 1);

        return $this->searches->matches(
            array_slice($found, $skipped, $perPage),
            count($found) > $skipped + $perPage
        );
    }

    /**
     * What every kind that can search found, in the order the kinds are registered
     *
     * @param string $words
     * @param int $storeId
     * @param int $limit The greatest number of matches each kind may answer
     * @return list<ReferenceMatchInterface>
     */
    private function found(string $words, int $storeId, int $limit): array
    {
        $query = $this->searches->query($words, $storeId, $limit);
        $found = [];
        foreach ($this->kinds->searches() as $kind) {
            // A kind answers at most what it was allowed to; one that answers more is held to the limit here, so a
            // page of a search costs the same whatever the kinds of the shop do.
            foreach (array_slice($kind->find($query), 0, $limit) as $match) {
                $found[] = $match;
            }
        }

        return $found;
    }
}
