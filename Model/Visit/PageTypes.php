<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\MegaMenuApi\Api\PageTypesInterface;

/**
 * The types of page a display rule can ask about, in the order the pool holds them
 *
 * Filled through the container configuration (argument `types`); a module adds a type with an item of its own. A
 * request is of the first type that covers its action.
 */
class PageTypes implements PageTypesInterface
{
    /**
     * @var array<string, PageTypeInterface>
     */
    private array $types = [];

    /**
     * @param array<array-key,PageTypeInterface> $types each found by its own code
     */
    public function __construct(array $types = [])
    {
        foreach ($types as $type) {
            $this->types[$type->getCode()] = $type;
        }
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        return array_map(static fn (PageTypeInterface $type): string => $type->getLabel(), $this->types);
    }

    /**
     * @inheritDoc
     */
    public function ofAction(string $fullActionName): string
    {
        foreach ($this->types as $code => $type) {
            if ($type->covers($fullActionName)) {
                return $code;
            }
        }

        return '';
    }
}
