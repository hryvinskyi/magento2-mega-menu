<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree;

use Hryvinskyi\MegaMenu\Model\Rule\RuleCheckerInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\PartKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Reads the own fields of a part as they are kept: in the order its kind writes them, its display rule in the stored
 * form of the expression
 *
 * The field `cond` of any part is its display rule: null, or an expression over the visit facts. Fields the kind
 * does not order follow the ones it does, in the order they were read; the kind refuses them if it does not take them.
 */
class PartFields
{
    private const RULE = 'cond';

    /**
     * @param ValuesReader $reader
     * @param RuleCheckerInterface $rules
     */
    public function __construct(
        private readonly ValuesReader $reader,
        private readonly RuleCheckerInterface $rules
    ) {
    }

    /**
     * Read a part's own fields: without its identifier, its kind and its children
     *
     * @param array<array-key,mixed> $fields
     * @param PartKindInterface $kind
     * @param string $path the place of the part in the document
     * @return ValuesInterface
     * @throws InvalidTreeException
     */
    public function read(array $fields, PartKindInterface $kind, string $path): ValuesInterface
    {
        $ordered = [];
        foreach ($kind->getFieldOrder() ?? [] as $name) {
            if (array_key_exists($name, $fields)) {
                $ordered[$name] = $fields[$name];
            }
        }
        $ordered += $fields;
        $rule = $ordered[self::RULE] ?? null;
        if (is_array($rule)) {
            $ordered[self::RULE] = $this->rules->storedForm($rule, $path . '.' . self::RULE);
        }

        return $this->reader->read($ordered, $path);
    }
}
