<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\Kind;

use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\ResolvedLinkFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Reference\UnfinishedAddress;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\ReferenceDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\ResolvedLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\LinkKindInterface;

/**
 * A reference to an address a person typed: `{"k": "url", "u": "/sale"}`
 *
 * The menu prints the address into a link, so it is taken only in a form that cannot run a script or send the
 * visitor to a host the address does not name: an absolute `http` or `https` address with a host, a path of the
 * shop starting with one "/" (two slashes, or a slash and a backslash, leave the host to the browser), a place on
 * the page starting with "#", or a `mailto:` or `tel:` address; at most 2000 characters.
 *
 * An address typed no further than `http://` or `https://` is taken too, and is no link until the rest is typed: the
 * title stands without one.
 *
 * A path is put after the store view's base address; anything else is written as typed. The link leads outside the
 * shop when it names a host other than the store view's. It is always available and has no name of its own.
 */
class AddressLinkKind implements LinkKindInterface
{
    public const CODE = 'url';

    /**
     * The field of the reference that holds the address as typed
     */
    public const ADDRESS = 'u';

    private const MAX_LENGTH = 2000;
    private const ABSOLUTE = '~^https?://[^/\\\\\s?#]+~i';
    private const HOST = '~^https?://(?:[^/\\\\\s?#@]*@)?([^/\\\\\s?#:]+)~i';
    private const ALLOWED = [
        self::ABSOLUTE,
        '~^/(?![/\\\\])~',
        '~^#~',
        '~^(?:mailto|tel):.~i',
    ];

    /**
     * @param ReferenceFields $fields
     * @param UnfinishedAddress $unfinished
     * @param StoreAddressInterface $stores
     * @param ResolvedLinkFactoryInterface $links
     * @param KindDescriptionFactoryInterface $kinds
     * @param FieldDescriptionFactoryInterface $descriptions
     */
    public function __construct(
        private readonly ReferenceFields $fields,
        private readonly UnfinishedAddress $unfinished,
        private readonly StoreAddressInterface $stores,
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
        $this->fields->only($reference, self::CODE, [self::ADDRESS], $path);
        $address = $reference->toArray()[self::ADDRESS] ?? null;
        if (!is_string($address) || !$this->isAllowed($address)) {
            throw new InvalidTreeException(
                __(
                    'An address starts with "http://" or "https://" and a host, with one "/", with "#", '
                    . 'with "mailto:" or with "tel:", and has at most %1 characters.',
                    self::MAX_LENGTH
                ),
                $this->fields->at($path, self::ADDRESS)
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function resolve(ValuesInterface $reference, WriteContextInterface $context): ResolvedLinkInterface
    {
        $address = $reference->text(self::ADDRESS);
        if ($this->unfinished->is($address)) {
            return $this->links->resolved(true, null, '', null);
        }
        $base = $this->stores->baseUrl($context->getStoreId());
        $host = $this->hostOf($address);
        $url = str_starts_with($address, '/') ? $base . ltrim($address, '/') : $address;
        $external = $host !== '' && strcasecmp($host, $this->hostOf($base)) !== 0;

        return $this->links->resolved(true, $this->links->link($url, $external, ''), '', null);
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?ReferenceDescriptionInterface
    {
        $inReference = '';

        return $this->kinds->referenceKind(self::CODE, (string)__('An address'), [
            $this->descriptions->text(
                self::ADDRESS,
                (string)__('The address'),
                $inReference,
                self::MAX_LENGTH,
                true
            ),
        ]);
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

    /**
     * Whether an address has a form the menu may print
     *
     * @param string $address
     * @return bool
     */
    private function isAllowed(string $address): bool
    {
        if ($address === '' || mb_strlen($address) > self::MAX_LENGTH) {
            return false;
        }
        if ($this->unfinished->is($address)) {
            return true;
        }
        foreach (self::ALLOWED as $form) {
            if (preg_match($form, $address) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * The host an absolute `http` or `https` address names, without a user name or a port
     *
     * @param string $address
     * @return string '' for any other address
     */
    private function hostOf(string $address): string
    {
        return preg_match(self::HOST, $address, $host) === 1 ? $host[1] : '';
    }
}
