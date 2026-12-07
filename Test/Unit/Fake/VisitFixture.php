<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\ExpressionTree\Model\ExpressionEvaluator;
use Hryvinskyi\MegaMenu\Model\Rule\RuleDates;
use Hryvinskyi\MegaMenu\Model\Rule\RuleVocabulary;
use Hryvinskyi\MegaMenu\Model\Visit\Factory\VisitFactoryAdapter;
use Hryvinskyi\MegaMenu\Model\Visit\FailingRules;
use Hryvinskyi\MegaMenu\Model\Visit\MenuForVisit;
use Hryvinskyi\MegaMenu\Model\Visit\MenuPreparation;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * The visit and its display rules as the container builds them, over the five visit facts the shop registers
 *
 * Visits are made for store view 1, whose clock stands at noon on 4 December 2026 unless a test sets it.
 */
class VisitFixture
{
    public const NOW = '2026-12-04 12:00:00';

    public static function visits(?\DateTimeImmutable $now = null): VisitFactoryAdapter
    {
        return new VisitFactoryAdapter(
            new VisitFactoryFake(),
            new StoreClocksFake($now ?? new \DateTimeImmutable(self::NOW, new \DateTimeZone('UTC')))
        );
    }

    public static function menuForVisit(?LoggerFake $log = null): MenuForVisit
    {
        $facts = TreeFixture::visitFacts();
        $values = new VisitValuesFake($facts);
        $written = new WrittenFactoryFake();

        return new MenuForVisit(
            new FailingRules(
                TreeFixture::expressions(),
                new ExpressionEvaluator(TreeFixture::operators()),
                new RuleVocabulary($facts),
                $values,
                $log ?? new LoggerFake()
            ),
            new MenuPreparation($written, $written, $written, $written),
            $values
        );
    }

    public static function ruleDates(): RuleDates
    {
        return new RuleDates(TreeFixture::expressions(), new RuleVocabulary(TreeFixture::visitFacts()));
    }

    /**
     * The keys of what a written menu shows a visit
     *
     * @return list<string>
     */
    public static function shown(WrittenMenuInterface $menu, VisitInterface $visit): array
    {
        $menus = self::menuForVisit();

        return WrittenDump::keys($menus->prepare($menu, $menus->variantOf($menu->getHead(), $visit)));
    }

    /**
     * A display rule that holds when every condition does
     *
     * @param array<string, string|null> ...$conditions
     * @return array<string, mixed>
     */
    public static function rule(array ...$conditions): array
    {
        return ['type' => RuleVocabulary::GROUP_TYPE, 'aggregator' => 'all', 'conditions' => array_values($conditions)];
    }

    /**
     * @return array<string, string|null>
     */
    public static function condition(string $fact, string $operator, string $value): array
    {
        return ['type' => $fact, 'attribute' => null, 'operator' => $operator, 'value' => $value];
    }

    /**
     * The stored text of a display rule, as the head of a written menu holds it
     *
     * @param array<string, mixed> $rule
     */
    public static function stored(array $rule): string
    {
        return TreeFixture::json($rule);
    }
}
