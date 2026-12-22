<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\ItemPart;
use Hryvinskyi\MegaMenu\Model\Tree\Structure\LinkPart;
use Hryvinskyi\MegaMenu\Model\Write\Rule\LinkToEmptyCategory;
use Hryvinskyi\MegaMenu\Model\Write\WriteSession;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;

/**
 * An item or a link the menu leaves out, because nothing can be bought in the category it leads to
 *
 * A warning for each, for all store views checked or for each one the category is empty in. A shop that keeps such
 * links in the menu has nothing to be told.
 */
class LinksWithoutProducts implements MenuCheckInterface
{
    public const CODE = 'without_products';

    /**
     * The parts the menu leaves out for an empty category
     */
    private const KINDS = [ItemPart::CODE, LinkPart::CODE];

    private const LINK = 'link';

    /**
     * @param FindingFactoryInterface $findings
     * @param ReferenceResolversInterface $resolvers
     * @param LinkToEmptyCategory $empty
     * @param WriteSession $session
     * @param StoreContexts $contexts
     * @param StoreSpread $spread
     */
    public function __construct(
        private readonly FindingFactoryInterface $findings,
        private readonly ReferenceResolversInterface $resolvers,
        private readonly LinkToEmptyCategory $empty,
        private readonly WriteSession $session,
        private readonly StoreContexts $contexts,
        private readonly StoreSpread $spread
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function findings(CheckSubjectInterface $subject): array
    {
        $this->session->start([]);
        $tree = $subject->getContent()->getTree();
        $storeIds = $subject->getStoreIds();
        $findings = [];
        foreach ($tree->getIds() as $partId) {
            $part = $tree->find($partId);
            if ($part === null || !in_array($part->getKind(), self::KINDS, true)) {
                continue;
            }
            foreach ($this->spread->of($this->leftOutIn($part, $storeIds), $storeIds) as $storeId) {
                $findings[] = $this->findings->create(self::CODE, FindingTone::Warn, $partId, $storeId);
            }
        }

        return $findings !== [] ? $findings : [$this->findings->create(self::CODE, FindingTone::Ok)];
    }

    /**
     * The store views whose menu leaves the part out
     *
     * @param PartInterface $part
     * @param list<int> $storeIds
     * @return list<int>
     */
    private function leftOutIn(PartInterface $part, array $storeIds): array
    {
        $reference = $part->getValues()->child(self::LINK);
        $resolver = $this->resolvers->resolverOf($reference->text(ReferenceFields::KIND));
        $leftOut = [];
        foreach ($this->contexts->of($storeIds) as $context) {
            if ($this->empty->isLeftOut($resolver->resolve($reference, $context), $context->getStoreId())) {
                $leftOut[] = $context->getStoreId();
            }
        }

        return $leftOut;
    }
}
