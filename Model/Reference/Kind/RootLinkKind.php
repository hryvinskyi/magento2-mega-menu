<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Kind;

use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;

/**
 * The root category of the store view being written: `{"k": "root"}`
 *
 * What a block reads its categories from; it answers the category and no link. Each shop has its own root, so it
 * travels unchanged.
 */
class RootLinkKind implements LinkKindInterface
{
    public const CODE = 'root';

    /**
     * @param ReferenceFields $fields
     * @param ShownCategoriesInterface $categories
     * @param ResolvedLinkFactoryInterface $links
     * @param KindDescriptionFactoryInterface $kinds
     */
    public function __construct(
        private readonly ReferenceFields $fields,
        private readonly ShownCategoriesInterface $categories,
        private readonly ResolvedLinkFactoryInterface $links,
        private readonly KindDescriptionFactoryInterface $kinds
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
    public function check(ValuesInterface $reference, string $path): void
    {
        $this->fields->only($reference, self::CODE, [], $path);
    }

    /**
     * @inheritDoc
     */
    public function resolve(ValuesInterface $reference, WriteContextInterface $context): ResolvedLinkInterface
    {
        return $this->links->resolved(true, null, '', $this->categories->rootOf($context->getStoreId()));
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?ReferenceDescriptionInterface
    {
        return $this->kinds->referenceKind(self::CODE, (string)__('The top of the catalogue'));
    }

    /**
     * @inheritDoc
     */
    public function export(ValuesInterface $reference): array
    {
        return $this->fields->portable($reference);
    }

    /**
     * @inheritDoc
     */
    public function import(array $portable): ?array
    {
        return $portable;
    }

    /**
     * @inheritDoc
     */
    public function nameOf(array $portable): string
    {
        return '';
    }

    /**
     * @inheritDoc
     */
    public function addressOf(array $portable): string
    {
        return '';
    }
}
