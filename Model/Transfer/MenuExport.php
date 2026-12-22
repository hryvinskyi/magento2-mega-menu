<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Catalogue\StoreAddressInterface;
use Hryvinskyi\MegaMenu\Model\Menu\CopiedTree;
use Hryvinskyi\MegaMenu\Model\Version\VersionLookupInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\VersionInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuExportInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * Writes menus into an export file
 *
 * A menu travels with its name, identifier and place, the tree and the Design of the regular version in effect (the
 * draft's for a menu never published; a live menu's unpublished draft stays behind) and its campaigns. Every
 * reference is written by its kind in the form another shop reads. A banner's picture travels as its path in the
 * media folder, not as the file. A campaign without dates is written without `starts_at` and `ends_at`, as a part of
 * a tree is written without a member it does not have. `shop` is the host of the default store view's base address.
 */
class MenuExport implements MenuExportInterface
{
    private const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        | JSON_THROW_ON_ERROR;
    private const NOT_IN_A_FILE_NAME = '/[^A-Za-z0-9-]/';
    private const HOST = '~^[a-z][a-z0-9+.-]*://(?:[^/@?#]*@)?([^/:?#]+)~i';

    /**
     * @param MenuRepositoryInterface $menus
     * @param CopiedTree $trees
     * @param VersionLookupInterface $versions
     * @param TreeParserInterface $parser
     * @param ReferenceWalk $walk
     * @param StoreAddressInterface $addresses
     * @param UtcClockInterface $clock
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly CopiedTree $trees,
        private readonly VersionLookupInterface $versions,
        private readonly TreeParserInterface $parser,
        private readonly ReferenceWalk $walk,
        private readonly StoreAddressInterface $addresses,
        private readonly UtcClockInterface $clock
    ) {
    }

    /**
     * @inheritDoc
     */
    public function export(array $menuIds): string
    {
        return json_encode(
            [
                ExportFormat::MARKER => ExportFormat::VERSION,
                ExportFormat::SHOP => $this->host(),
                ExportFormat::EXPORTED_AT => $this->clock->now()->format(ExportFormat::INSTANT),
                ExportFormat::MENUS => array_map(fn (int $menuId): array => $this->menu($menuId), $menuIds),
            ],
            self::JSON_FLAGS
        );
    }

    /**
     * @inheritDoc
     */
    public function fileName(array $menuIds): string
    {
        $shop = (string)preg_replace(self::NOT_IN_A_FILE_NAME, '-', $this->host());
        $name = count($menuIds) === 1 ? $this->menus->get($menuIds[0])->getCode() : 'mega-menu';

        return $name . '-' . $shop . '.json';
    }

    /**
     * One menu of the file
     *
     * @param int $menuId
     * @return array<string, mixed>
     */
    private function menu(int $menuId): array
    {
        $menu = $this->menus->get($menuId);
        $exported = $this->trees->content($menuId);

        return [
            ExportFormat::CODE => $menu->getCode(),
            ExportFormat::NAME => $menu->getName(),
            ExportFormat::PLACE => $menu->getPlace(),
            ExportFormat::DESIGN => $exported->getDesign()->toArray(),
            ExportFormat::REGULAR => $this->walk->exportTree(
                $this->decoded($this->parser->print($exported->getTree()))
            ),
            ExportFormat::CAMPAIGNS => array_map(
                fn (VersionInterface $campaign): array => [
                    ExportFormat::NAME => $campaign->getName(),
                    ...$this->dates($campaign),
                    ExportFormat::CHANGES => $this->walk->exportChanges(
                        $this->decoded($this->parser->printChanges($campaign->getChanges()))
                    ),
                ],
                $this->campaignsOf($menuId)
            ),
        ];
    }

    /**
     * The dates a campaign has, under the members that name them; none for a campaign without dates
     *
     * @param VersionInterface $campaign
     * @return array<string, string>
     */
    private function dates(VersionInterface $campaign): array
    {
        return array_filter(
            [ExportFormat::STARTS_AT => $campaign->getStartsAt(), ExportFormat::ENDS_AT => $campaign->getEndsAt()],
            static fn (?string $date): bool => $date !== null
        );
    }

    /**
     * The campaigns of a menu, in the order they were made
     *
     * @param int $menuId
     * @return list<VersionInterface>
     */
    private function campaignsOf(int $menuId): array
    {
        $campaigns = array_values(array_filter(
            $this->versions->listOf($menuId),
            static fn (VersionInterface $version): bool => $version->getKind() === VersionInterface::KIND_CAMPAIGN
        ));
        usort(
            $campaigns,
            static fn (VersionInterface $one, VersionInterface $other): int => $one->getId() <=> $other->getId()
        );

        return $campaigns;
    }

    /**
     * The host of the default store view's base address
     *
     * @return string
     */
    private function host(): string
    {
        return preg_match(self::HOST, $this->addresses->defaultBaseUrl(), $host) === 1 ? $host[1] : '';
    }

    /**
     * A stored document, decoded
     *
     * @param string $json
     * @return array<array-key, mixed>
     */
    private function decoded(string $json): array
    {
        $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
