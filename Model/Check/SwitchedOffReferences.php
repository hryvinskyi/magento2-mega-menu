<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check;

use Hryvinskyi\MegaMenu\Model\Reference\PortableReferencesInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Check\MenuCheckInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * A reference to a thing of the shop — a category, a CMS page — that a store view does not show: switched off, not
 * in the store view, or gone. The menu leaves such a link out until the thing is back
 *
 * Every reference of every part is answered by its own kind, as when the menu is written, wherever in the part it
 * stands. A reference that names no thing of the shop (an address, "no link", the categories of a tab) is never one,
 * even where it leads nowhere: what tells them apart is whether the kind names a thing by it for another shop. A
 * warning for each such reference, with its kind and its place in the part, for all store views checked or for each
 * one that does not show the thing.
 */
class SwitchedOffReferences implements MenuCheckInterface
{
    public const CODE = 'switched_off';

    /**
     * @param FindingFactoryInterface $findings
     * @param ReferenceWalk $walk
     * @param ValuesReader $reader
     * @param ReferenceResolversInterface $resolvers
     * @param PortableReferencesInterface $portables
     * @param StoreContexts $contexts
     * @param StoreSpread $spread
     */
    public function __construct(
        private readonly FindingFactoryInterface $findings,
        private readonly ReferenceWalk $walk,
        private readonly ValuesReader $reader,
        private readonly ReferenceResolversInterface $resolvers,
        private readonly PortableReferencesInterface $portables,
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
        $tree = $subject->getContent()->getTree();
        $storeIds = $subject->getStoreIds();
        $contexts = $this->contexts->of($storeIds);
        $findings = [];
        foreach ($tree->getIds() as $partId) {
            $values = $tree->find($partId)?->getValues();
            if ($values === null) {
                continue;
            }
            foreach ($this->referencesIn($values->toArray()) as [$place, $reference]) {
                $kind = (string)($reference[ReferenceFields::KIND] ?? '');
                try {
                    $read = $this->reader->read($reference, $place);
                } catch (InvalidTreeException) {
                    continue;
                }
                $resolver = $this->resolvers->resolverOf($kind);
                $hidden = [];
                foreach ($contexts as $context) {
                    if (!$resolver->resolve($read, $context)->isAvailable()) {
                        $hidden[] = $context->getStoreId();
                    }
                }
                $portable = $this->portables->portableOf($kind);
                if ($hidden === [] || $portable->nameOf($portable->export($read)) === '') {
                    continue;
                }
                foreach ($this->spread->of($hidden, $storeIds) as $storeId) {
                    $findings[] = $this->findings->create(
                        self::CODE,
                        FindingTone::Warn,
                        $partId,
                        $storeId,
                        ['kind' => $kind, 'place' => $place]
                    );
                }
            }
        }

        return $findings !== [] ? $findings : [$this->findings->create(self::CODE, FindingTone::Ok)];
    }

    /**
     * Every reference a part's fields hold, with its place among them
     *
     * @param array<array-key,mixed> $fields
     * @return list<array{string, array<string, string|int>}>
     */
    private function referencesIn(array $fields): array
    {
        $references = [];
        $this->walk->map(
            $fields,
            '',
            function (array $reference, string $place) use (&$references): array {
                $references[] = [$place, $this->walk->portable($reference)];

                return $reference;
            }
        );

        return $references;
    }
}
