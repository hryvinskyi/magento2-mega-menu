<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Factory;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceMatchesFactory;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceMatchFactory;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceQueryFactory;
use Hryvinskyi\MegaMenu\Model\Reference\SearchFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceQueryInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceMatchFactoryInterface;

/**
 * Delegates to the generated factories of searches, their answers and the matches inside them
 *
 * The words of a search and the fields of a reference travel inside an array to the generated factory, which reads
 * a member named `instance` or `argument` as wiring of its own: a reference holds the field naming its kind and the
 * fields that kind takes, and no kind of the module names a field either of those.
 */
class SearchFactoryAdapter implements SearchFactoryInterface, ReferenceMatchFactoryInterface
{
    /**
     * @param ReferenceQueryFactory $queries
     * @param ReferenceMatchFactory $matches
     * @param ReferenceMatchesFactory $pages
     */
    public function __construct(
        private readonly ReferenceQueryFactory $queries,
        private readonly ReferenceMatchFactory $matches,
        private readonly ReferenceMatchesFactory $pages
    ) {
    }

    /**
     * @inheritDoc
     */
    public function query(string $words, int $storeId, int $limit): ReferenceQueryInterface
    {
        return $this->queries->create(['words' => $words, 'storeId' => $storeId, 'limit' => $limit]);
    }

    /**
     * @inheritDoc
     */
    public function matches(array $matches, bool $more): ReferenceMatchesInterface
    {
        return $this->pages->create(['matches' => $matches, 'more' => $more]);
    }

    /**
     * @inheritDoc
     */
    public function found(
        string $kind,
        string $label,
        array $reference,
        string $name,
        string $path
    ): ReferenceMatchInterface {
        return $this->matches->create([
            'kind' => $kind,
            'label' => $label,
            'reference' => $reference,
            'name' => $name,
            'path' => $path,
        ]);
    }
}
