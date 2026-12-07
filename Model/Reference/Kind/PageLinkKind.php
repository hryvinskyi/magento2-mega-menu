<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Kind;

use Hryvinskyi\MegaMenu\Model\Catalogue\PageReaderInterface;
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
 * A reference to a CMS page by its identifier: `{"k": "cms", "id": "contact"}`
 *
 * It leads to the page under its title, and is not available when no enabled page has the identifier in the store
 * view. The identifier is the same in every shop that has the page, so it travels as it is, with the page's address
 * beside it to be kept where the other shop has no page with the identifier.
 */
class PageLinkKind implements LinkKindInterface
{
    public const CODE = 'cms';

    private const ID = 'id';
    private const ADDRESS = 'address';

    /**
     * @param ReferenceFields $fields
     * @param PageReaderInterface $pages
     * @param ResolvedLinkFactoryInterface $links
     * @param KindDescriptionFactoryInterface $kinds
     * @param FieldDescriptionFactoryInterface $descriptions
     */
    public function __construct(
        private readonly ReferenceFields $fields,
        private readonly PageReaderInterface $pages,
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
        $identifier = $reference->toArray()[self::ID] ?? null;
        if (!is_string($identifier) || $identifier === '') {
            throw new InvalidTreeException(
                __('A reference to a CMS page names the page by its identifier.'),
                $this->fields->at($path, self::ID)
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function resolve(ValuesInterface $reference, WriteContextInterface $context): ResolvedLinkInterface
    {
        $page = $this->pages->get($context->getStoreId(), $reference->text(self::ID));
        if ($page === null) {
            return $this->links->resolved(false, null, '', null);
        }

        return $this->links->resolved(
            true,
            $this->links->link($page->getUrl(), false, WrittenLinkInterface::TARGET_CMS_PAGE . $page->getIdentifier()),
            $page->getTitle(),
            null
        );
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?ReferenceDescriptionInterface
    {
        return $this->kinds->referenceKind(self::CODE, (string)__('A page of the shop'), [
            $this->descriptions->text(self::ID, (string)__('Identifier of the page'), null, true),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function export(ValuesInterface $reference): array
    {
        $identifier = $reference->text(self::ID);

        return [ReferenceFields::KIND => self::CODE, self::ID => $identifier, self::ADDRESS => '/' . $identifier];
    }

    /**
     * @inheritDoc
     */
    public function import(array $portable): ?array
    {
        $identifier = $this->fields->text($portable, self::ID);
        if ($identifier === '' || !$this->pages->existsAnywhere($identifier)) {
            return null;
        }

        return [ReferenceFields::KIND => self::CODE, self::ID => $identifier];
    }

    /**
     * @inheritDoc
     */
    public function nameOf(array $portable): string
    {
        return $this->fields->text($portable, self::ID);
    }

    /**
     * @inheritDoc
     */
    public function addressOf(array $portable): string
    {
        return $this->fields->text($portable, self::ADDRESS);
    }
}
