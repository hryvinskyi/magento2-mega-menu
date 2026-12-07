<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenHeadInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuLookupInterface;
use Hryvinskyi\MegaMenuApi\Api\WrittenMenuProviderInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\ObjectManager\ResetAfterRequestInterface;

/**
 * Hands a page the written menus it prints, from the module's own table
 *
 * Heads are remembered for the length of the request, so a page that asks twice queries once. A live menu that has
 * no written menu for the store view asked about is written then, by the same writer as every other write. The
 * document is read and decoded only when the menu itself is asked for.
 *
 * The lookups that only read are answered from the same table and remember their answers the same way, and write
 * nothing: a menu they find missing stays missing.
 */
class WrittenMenuProvider implements
    WrittenMenuProviderInterface,
    WrittenMenuLookupInterface,
    ResetAfterRequestInterface
{
    /**
     * @var array<string, WrittenHeadInterface|null>
     */
    private array $heads = [];

    /**
     * @var array<string, WrittenMenuInterface>
     */
    private array $menus = [];

    /**
     * @param WrittenHeadsInterface $store
     * @param WrittenDocumentsInterface $documents
     * @param FirstRequestWrite $firstWrite
     * @param WrittenMenuCodec $codec
     */
    public function __construct(
        private readonly WrittenHeadsInterface $store,
        private readonly WrittenDocumentsInterface $documents,
        private readonly FirstRequestWrite $firstWrite,
        private readonly WrittenMenuCodec $codec
    ) {
    }

    /**
     * @inheritDoc
     */
    public function headOfHeader(int $storeId): ?WrittenHeadInterface
    {
        return $this->remembered(
            'header:' . $storeId,
            fn (): ?WrittenHeadInterface => $this->headOfFound($this->store->headerOf($storeId), $storeId)
        );
    }

    /**
     * @inheritDoc
     */
    public function headOfCode(string $code, int $storeId): ?WrittenHeadInterface
    {
        return $this->remembered(
            'code:' . $storeId . ':' . $code,
            fn (): ?WrittenHeadInterface => $this->headOfFound($this->store->ofCode($code, $storeId), $storeId)
        );
    }

    /**
     * @inheritDoc
     *
     * Remembered apart from headOfCode(), so a menu that is not written yet, answered as none here, is still written
     * when a page of the same request asks for it there.
     */
    public function writtenHeadOfCode(string $code, int $storeId): ?WrittenHeadInterface
    {
        return $this->remembered(
            'written code:' . $storeId . ':' . $code,
            fn (): ?WrittenHeadInterface => $this->store->ofCode($code, $storeId)[1] ?? null
        );
    }

    /**
     * @inheritDoc
     *
     * A menu that has no written menu for the store view is answered as none and nothing is written, however often
     * it is asked; what this request read is remembered under a key of its own.
     *
     * @throws \JsonException When the stored document is not JSON
     */
    public function writtenMenuOf(int $menuId, int $storeId): ?WrittenMenuInterface
    {
        $head = $this->remembered(
            'written menu:' . $storeId . ':' . $menuId,
            fn (): ?WrittenHeadInterface => $this->store->head($menuId, $storeId)
        );

        return $head === null ? null : $this->menuOf($head);
    }

    /**
     * @inheritDoc
     *
     * @throws NoSuchEntityException When the written menu was removed after its head was read
     * @throws \JsonException When the stored document is not JSON
     */
    public function menuOf(WrittenHeadInterface $head): WrittenMenuInterface
    {
        $key = $head->getMenuId() . ':' . $head->getStoreId() . ':' . $head->getRevision();
        if (!isset($this->menus[$key])) {
            $document = $this->documents->document($head->getMenuId(), $head->getStoreId())
                ?? throw new NoSuchEntityException(
                    __('Menu %1 has no written menu for store view %2.', $head->getMenuId(), $head->getStoreId())
                );
            $this->menus[$key] = $this->codec->decode($document);
        }

        return $this->menus[$key];
    }

    /**
     * Forget what this request read
     *
     * @return void
     */
    public function _resetState(): void
    {
        $this->heads = [];
        $this->menus = [];
    }

    /**
     * The head of a menu found, written first when the menu has none for the store view
     *
     * @param array{int,WrittenHeadInterface|null}|null $found
     * @param int $storeId
     * @return WrittenHeadInterface|null
     */
    private function headOfFound(?array $found, int $storeId): ?WrittenHeadInterface
    {
        if ($found === null) {
            return null;
        }
        [$menuId, $head] = $found;

        return $head ?? $this->firstWrite->headOf($menuId, $storeId);
    }

    /**
     * A head read once for the request
     *
     * @param string $key
     * @param callable():(WrittenHeadInterface|null) $read
     * @return WrittenHeadInterface|null
     */
    private function remembered(string $key, callable $read): ?WrittenHeadInterface
    {
        if (!array_key_exists($key, $this->heads)) {
            $this->heads[$key] = $read();
        }

        return $this->heads[$key];
    }
}
