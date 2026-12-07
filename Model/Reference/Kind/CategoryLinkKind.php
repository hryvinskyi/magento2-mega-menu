<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Kind;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryPathsInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\ShownCategoriesInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;

/**
 * A reference to a category of this shop: `{"k": "cat", "id": 12}`
 *
 * It leads to the category's page in the store view, under the category's name there. It is not available when the
 * category is inactive in the store view (it still answers the address its page would have) or when the store view
 * does not have it (it answers no link). Another shop reads it by its path of URL keys, since the ID is a row of
 * this shop; the address the default store view serves it at travels beside the path, to be kept where the other
 * shop lacks the category.
 */
class CategoryLinkKind implements LinkKindInterface
{
    public const CODE = 'cat';

    private const ID = 'id';
    private const FIRST_ID = 1;
    private const PATH = 'path';
    private const ADDRESS = 'address';

    /**
     * @param ReferenceFields $fields
     * @param ShownCategoriesInterface $categories
     * @param CategoryPathsInterface $paths
     * @param ResolvedLinkFactoryInterface $links
     * @param KindDescriptionFactoryInterface $kinds
     * @param FieldDescriptionFactoryInterface $descriptions
     */
    public function __construct(
        private readonly ReferenceFields $fields,
        private readonly ShownCategoriesInterface $categories,
        private readonly CategoryPathsInterface $paths,
        private readonly ResolvedLinkFactoryInterface $links,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly FieldDescriptionFactoryInterface $descriptions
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
        $this->fields->only($reference, self::CODE, [self::ID], $path);
        $id = $reference->toArray()[self::ID] ?? null;
        if (!is_int($id) || $id < self::FIRST_ID) {
            throw new InvalidTreeException(
                __('A reference to a category names the category by its ID, a whole number above 0.'),
                $this->fields->at($path, self::ID)
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function resolve(ValuesInterface $reference, WriteContextInterface $context): ResolvedLinkInterface
    {
        $category = $this->categories->get($context->getStoreId(), $reference->number(self::ID));
        if ($category === null) {
            return $this->links->resolved(false, null, '', null);
        }

        return $this->links->resolved(
            $category->isActive(),
            $this->links->link($category->getUrl(), false, WrittenLinkInterface::TARGET_CATEGORY . $category->getId()),
            $category->getName(),
            $category->getId()
        );
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?ReferenceDescriptionInterface
    {
        return $this->kinds->referenceKind(self::CODE, (string)__('A category'), [
            $this->descriptions->number(self::ID, (string)__('The category'), self::FIRST_ID, null, true),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function export(ValuesInterface $reference): array
    {
        $id = $reference->number(self::ID);

        return [
            ReferenceFields::KIND => self::CODE,
            self::PATH => $this->paths->pathOf($id) ?? '',
            self::ADDRESS => $this->paths->addressOf($id),
        ];
    }

    /**
     * @inheritDoc
     */
    public function import(array $portable): ?array
    {
        $path = $this->fields->text($portable, self::PATH);
        $id = $path === '' ? null : $this->paths->idOfPath($path);

        return $id === null ? null : [ReferenceFields::KIND => self::CODE, self::ID => $id];
    }

    /**
     * @inheritDoc
     */
    public function nameOf(array $portable): string
    {
        return $this->fields->text($portable, self::PATH);
    }

    /**
     * @inheritDoc
     */
    public function addressOf(array $portable): string
    {
        return $this->fields->text($portable, self::ADDRESS);
    }
}
