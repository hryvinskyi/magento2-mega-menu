<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Kind;

use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;

/**
 * No link: `{"k": "none"}`, a title that leads nowhere; always available, the same in every shop
 */
class NoLinkKind implements LinkKindInterface
{
    public const CODE = 'none';

    /**
     * @param ReferenceFields $fields
     * @param ResolvedLinkFactoryInterface $links
     * @param KindDescriptionFactoryInterface $kinds
     */
    public function __construct(
        private readonly ReferenceFields $fields,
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
        return $this->links->resolved(true, null, '', null);
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?ReferenceDescriptionInterface
    {
        return $this->kinds->referenceKind(self::CODE, (string)__('Nothing: a title that leads nowhere'));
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
