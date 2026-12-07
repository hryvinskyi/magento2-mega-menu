<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Rule;

use Hryvinskyi\ExpressionTree\Api\VocabularyInterface;
use Hryvinskyi\MegaMenu\Model\Visit\VisitFacts;

/**
 * What a menu's display rules may say: a condition is about a visit fact, with an operator that fact offers
 */
class RuleVocabulary implements VocabularyInterface
{
    /**
     * The type a display rule's groups are stored with
     */
    public const GROUP_TYPE = 'mega_menu/combine';

    /**
     * @param VisitFacts $facts
     */
    public function __construct(private readonly VisitFacts $facts)
    {
    }

    /**
     * @inheritDoc
     */
    public function getGroupType(): string
    {
        return self::GROUP_TYPE;
    }

    /**
     * @inheritDoc
     */
    public function hasField(string $field): bool
    {
        return $this->facts->has($field);
    }

    /**
     * @inheritDoc
     */
    public function getOperators(string $field): array
    {
        return $this->facts->has($field) ? $this->facts->get($field)->getOperators() : [];
    }
}
