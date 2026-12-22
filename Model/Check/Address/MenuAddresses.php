<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

use Hryvinskyi\MegaMenu\Model\Catalogue\DefaultStoreViewInterface;
use Hryvinskyi\MegaMenu\Model\Version\CurrentRegular;
use Hryvinskyi\MegaMenu\Model\Version\DraftStoreInterface;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;

/**
 * Finds the addresses only a visit can judge in what each menu shows or may show: its draft, the regular version in
 * effect now and every campaign it holds
 *
 * An address that starts with `http://` or `https://` is one. A path of the shop is one when the shop's own records
 * cannot tell whether anything answers at it, and is visited after the address of each store view the menu serves or
 * its draft places it in, or of the default store view for a menu in none. A reference counts wherever it stands, in
 * a part's fields or in a campaign's changes. A regular version no longer in effect is not looked at.
 */
class MenuAddresses implements MenuAddressesInterface
{
    /**
     * @param MenuRepositoryInterface $menus
     * @param DraftStoreInterface $drafts
     * @param CurrentRegular $live
     * @param VersionLookupInterface $versions
     * @param TypedAddresses $typed
     * @param ShopPathsInterface $paths
     * @param DefaultStoreViewInterface $defaults
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly DraftStoreInterface $drafts,
        private readonly CurrentRegular $live,
        private readonly VersionLookupInterface $versions,
        private readonly TypedAddresses $typed,
        private readonly ShopPathsInterface $paths,
        private readonly DefaultStoreViewInterface $defaults
    ) {
    }

    /**
     * @inheritDoc
     */
    public function all(): array
    {
        $found = [];
        $inside = [];
        foreach ($this->menus->getList() as $menu) {
            $draft = $this->drafts->draftOf($menu->getId());
            $storeIds = $this->storesOf($menu, $draft);
            foreach (array_unique($this->addressesOf($menu->getId(), $draft)) as $address) {
                if (!$this->typed->isPath($address)) {
                    $found[$address] = true;
                    continue;
                }
                foreach ($storeIds as $storeId) {
                    $inside[$storeId][$address] = true;
                }
            }
        }
        foreach ($inside as $storeId => $paths) {
            foreach ($this->paths->verdicts($storeId, array_keys($paths)) as $path => $verdict) {
                if ($verdict === PathVerdict::Undecided) {
                    $found[$this->paths->addressOf($storeId, $path)] = true;
                }
            }
        }

        return array_keys($found);
    }

    /**
     * The store views whose addresses a menu's paths are visited after
     *
     * @param MenuInterface $menu
     * @param VersionInterface|null $draft
     * @return list<int>
     */
    private function storesOf(MenuInterface $menu, ?VersionInterface $draft): array
    {
        $storeIds = array_values(array_unique([
            ...$menu->getStoreIds(),
            ...$draft?->getPlacement()?->getStoreIds() ?? [],
        ]));

        return $storeIds !== [] ? $storeIds : [$this->defaults->defaultStoreId()];
    }

    /**
     * The addresses typed into a menu's draft, its regular version in effect and its campaigns
     *
     * @param int $menuId
     * @param VersionInterface|null $draft
     * @return list<string>
     */
    private function addressesOf(int $menuId, ?VersionInterface $draft): array
    {
        $found = [
            ...$this->inParts($draft?->getTree()?->getParts() ?? []),
            ...$this->inParts($this->live->of($menuId)?->getTree()?->getParts() ?? []),
        ];
        foreach ($this->versions->listOf($menuId) as $version) {
            if ($version->getKind() !== VersionInterface::KIND_CAMPAIGN) {
                continue;
            }
            foreach ($version->getChanges() as $change) {
                array_push($found, ...$this->typed->in($change->getValues()->toArray()));
            }
        }

        return $found;
    }

    /**
     * The addresses typed into parts and into everything inside them
     *
     * @param list<PartInterface> $parts
     * @return list<string>
     */
    private function inParts(array $parts): array
    {
        $found = [];
        foreach ($parts as $part) {
            array_push(
                $found,
                ...$this->typed->in($part->getValues()->toArray()),
                ...$this->inParts($part->getChildren())
            );
        }

        return $found;
    }
}
