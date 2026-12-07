<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Reads the display rule a part of a menu carries
 */
interface RuleCheckerInterface
{
    /**
     * Get a display rule in the stored form of the expression it is kept as
     *
     * @param array<array-key,mixed> $rule the rule as a document holds it, already decoded
     * @param string $path the place of the rule in the document
     * @return array<string, mixed>
     * @throws InvalidTreeException naming $path, or a place inside the rule, when it is not a rule about a visit
     */
    public function storedForm(array $rule, string $path): array;
}
