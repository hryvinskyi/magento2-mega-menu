<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Visit;

use Hryvinskyi\ExpressionTree\Api\Data\ExpressionInterface;
use Hryvinskyi\ExpressionTree\Api\Exception\InvalidExpressionException;
use Hryvinskyi\ExpressionTree\Api\ExpressionEvaluatorInterface;
use Hryvinskyi\ExpressionTree\Api\ExpressionParserInterface;
use Hryvinskyi\MegaMenu\Model\Rule\RuleVocabulary;
use Hryvinskyi\MegaMenuApi\Api\Data\Visit\VisitInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Psr\Log\LoggerInterface;

/**
 * The parts of a written menu whose display rule fails for a visit
 *
 * A stored rule that no longer reads as one about a visit — a fact its module no longer registers, an operator a fact
 * no longer offers — fails: a broken rule must not show what it was meant to hide. Such a rule is written to the
 * platform's log, whatever the module's own log setting, once per menu, store view and part for as long as this
 * object lives; the rule is read once for as long as this object lives.
 */
class FailingRules
{
    /**
     * @var array<string, ExpressionInterface|InvalidExpressionException> stored text → its expression or its fault
     */
    private array $read = [];

    /**
     * @var array<string, true> the parts whose broken rule was logged
     */
    private array $logged = [];

    /**
     * @param ExpressionParserInterface $expressions
     * @param ExpressionEvaluatorInterface $evaluator
     * @param RuleVocabulary $vocabulary
     * @param VisitValuesFactoryInterface $values
     * @param LoggerInterface $logger
     */
    public function __construct(
        private readonly ExpressionParserInterface $expressions,
        private readonly ExpressionEvaluatorInterface $evaluator,
        private readonly RuleVocabulary $vocabulary,
        private readonly VisitValuesFactoryInterface $values,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * The identifiers of the parts whose rule fails for the visit, in the order the head holds the rules
     *
     * @param WrittenHeadInterface $head
     * @param VisitInterface $visit
     * @return list<string>
     */
    public function partsOf(WrittenHeadInterface $head, VisitInterface $visit): array
    {
        $facts = $this->values->facts($visit);
        $failing = [];
        foreach ($head->getRules() as $partId => $stored) {
            $expression = $this->read($stored);
            if ($expression instanceof InvalidExpressionException) {
                $this->logBroken($head, (string)$partId, $expression);
                $failing[] = (string)$partId;
                continue;
            }
            if (!$this->evaluator->holds($expression, $facts)) {
                $failing[] = (string)$partId;
            }
        }

        return $failing;
    }

    /**
     * The expression a stored rule holds, or why it holds none
     *
     * @param string $stored
     * @return ExpressionInterface|InvalidExpressionException
     */
    private function read(string $stored): ExpressionInterface|InvalidExpressionException
    {
        if (!isset($this->read[$stored])) {
            try {
                $this->read[$stored] = $this->expressions->parse($stored, $this->vocabulary);
            } catch (InvalidExpressionException $e) {
                $this->read[$stored] = $e;
            }
        }

        return $this->read[$stored];
    }

    /**
     * Write a broken rule to the platform's log, the first time it is met for its part
     *
     * @param WrittenHeadInterface $head
     * @param string $partId
     * @param InvalidExpressionException $fault
     * @return void
     */
    private function logBroken(WrittenHeadInterface $head, string $partId, InvalidExpressionException $fault): void
    {
        $key = $head->getMenuId() . '/' . $head->getStoreId() . '/' . $partId;
        if (isset($this->logged[$key])) {
            return;
        }
        $this->logged[$key] = true;
        $this->logger->warning(
            'A display rule of a mega menu no longer reads as a rule about a visit; its part is hidden.',
            [
                'menu' => $head->getCode(),
                'store' => $head->getStoreId(),
                'part' => $partId,
                'place' => $fault->getPath(),
                'reason' => $fault->getMessage(),
            ]
        );
    }
}
