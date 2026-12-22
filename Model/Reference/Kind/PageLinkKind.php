<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Kind;

use Hryvinskyi\MegaMenu\Model\Catalogue\PageFactInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\SearchedPagesInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceMatchInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Reference\ReferenceQueryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceMatchFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Reference\ReferenceSearchInterface;

/**
 * A reference to a CMS page by its identifier: `{"k": "cms", "id": "contact"}`
 *
 * It leads to the page under its title. A page that is switched off is not available, and keeps its title and the
 * address it would have; where no page of the store view has the identifier, the reference leads nowhere. The
 * identifier is the same in every shop that has the page, so it travels as it is, with the page's address beside it to
 * be kept where the other shop has no page with the identifier.
 *
 * A person building a menu finds a page by its title, which is why this kind can also be searched; a match names
 * the page's identifier, so two pages of one title are told apart.
 */
class PageLinkKind implements LinkKindInterface, ReferenceSearchInterface
{
    public const CODE = 'cms';

    private const ID = 'id';
    private const ADDRESS = 'address';

    /**
     * @param ReferenceFields $fields
     * @param SearchedPagesInterface $pages
     * @param ResolvedLinkFactoryInterface $links
     * @param KindDescriptionFactoryInterface $kinds
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param ReferenceMatchFactoryInterface $matches
     */
    public function __construct(
        private readonly ReferenceFields $fields,
        private readonly SearchedPagesInterface $pages,
        private readonly ResolvedLinkFactoryInterface $links,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly ReferenceMatchFactoryInterface $matches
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
            $page->isActive(),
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
        $inReference = '';

        return $this->kinds->referenceKind(self::CODE, $this->label(), [
            $this->descriptions->text(self::ID, (string)__('Identifier of the page'), $inReference, null, true),
        ]);
    }

    /**
     * @inheritDoc
     */
    public function find(ReferenceQueryInterface $query): array
    {
        $label = $this->label();

        return array_map(
            fn (PageFactInterface $page): ReferenceMatchInterface => $this->matches->found(
                self::CODE,
                $label,
                [ReferenceFields::KIND => self::CODE, self::ID => $page->getIdentifier()],
                $page->getTitle(),
                $page->getIdentifier()
            ),
            $this->pages->named($query->getStoreId(), $query->getWords(), $query->getLimit())
        );
    }

    /**
     * The wording this kind reads under, translated
     *
     * @return string
     */
    private function label(): string
    {
        return (string)__('A page of the shop');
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
