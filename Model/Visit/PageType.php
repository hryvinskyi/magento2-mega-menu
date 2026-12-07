<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

/**
 * A type of page described by data: its code, its name, the full action names that show it, and the beginnings of
 * full action names that show it
 *
 * Each type is a virtual type of this class in the container configuration.
 */
class PageType implements PageTypeInterface
{
    /**
     * @param string $code
     * @param string $label the name as an admin reads it, translated
     * @param array<array-key,string> $actions full action names matched whole
     * @param array<array-key,string> $prefixes beginnings of full action names
     */
    public function __construct(
        private readonly string $code,
        private readonly string $label,
        private readonly array $actions = [],
        private readonly array $prefixes = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * @inheritDoc
     */
    public function covers(string $fullActionName): bool
    {
        if (in_array($fullActionName, $this->actions, true)) {
            return true;
        }
        foreach ($this->prefixes as $prefix) {
            if ($prefix !== '' && str_starts_with($fullActionName, $prefix)) {
                return true;
            }
        }

        return false;
    }
}
