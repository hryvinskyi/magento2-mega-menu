<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer;

use Hryvinskyi\Clock\Api\UtcClockInterface;
use Hryvinskyi\MegaMenu\Model\Menu\FreeCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Storage\TransactionInterface;
use Hryvinskyi\MegaMenu\Model\Transfer\Read\ExportReading;
use Hryvinskyi\MegaMenu\Model\Version\CampaignStoreInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportPreviewInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuImportInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * Previews an export file and creates its menus in this shop
 *
 * Each menu arrives as "‹name› (imported)" under the first identifier free from the one worked out of the file's,
 * placed as the file places it, in no store view, with its draft holding the file's Design and its campaigns, all in
 * one transaction. Two menus of one file that name the same identifier therefore take two: the search for a free
 * one runs on the connection of the transaction, which already holds the menus created a moment before.
 * Nothing an import creates is live: no header changes, no event is fired, no page is purged.
 * Each menu created is answered with the versions it arrived with (its draft and its campaigns) and the links that
 * stand in it, as the reading of the file with the choices made counted them.
 */
class MenuImport implements MenuImportInterface
{
    /**
     * @param ExportReading $reading
     * @param MenuCreationInterface $menus
     * @param CampaignStoreInterface $versions
     * @param MenuRepositoryInterface $repository
     * @param TransactionInterface $transaction
     * @param FreeCode $codes
     * @param MenuName $names
     * @param TreeParserInterface $parser
     * @param UtcClockInterface $clock
     * @param TransferFactoryInterface $factory
     */
    public function __construct(
        private readonly ExportReading $reading,
        private readonly MenuCreationInterface $menus,
        private readonly CampaignStoreInterface $versions,
        private readonly MenuRepositoryInterface $repository,
        private readonly TransactionInterface $transaction,
        private readonly FreeCode $codes,
        private readonly MenuName $names,
        private readonly TreeParserInterface $parser,
        private readonly UtcClockInterface $clock,
        private readonly TransferFactoryInterface $factory
    ) {
    }

    /**
     * @inheritDoc
     */
    public function preview(string $json): ImportPreviewInterface
    {
        return $this->reading->read($json, [])['preview'];
    }

    /**
     * @inheritDoc
     */
    public function import(string $json, array $choices, string $actor, bool $withDates = true): array
    {
        $read = $this->reading->read($json, $choices)['menus'];
        $now = $this->clock->now()->format(ExportFormat::INSTANT);
        $menuIds = $this->transaction->run(function () use ($read, $actor, $now, $withDates): array {
            $menuIds = [];
            foreach ($read as $menu) {
                $menuId = $this->menus->insert(
                    $this->codes->nextFree($menu['code']),
                    $this->names->ofImport($menu['name']),
                    $menu['place'],
                    [],
                    $menu['design'],
                    $menu['draft'],
                    $actor
                );
                foreach ($menu['campaigns'] as $campaign) {
                    $this->versions->insertCampaign(
                        $menuId,
                        $campaign['name'],
                        $this->parser->printChanges($campaign['changes']),
                        $withDates ? $campaign['startsAt'] : null,
                        $withDates ? $campaign['endsAt'] : null,
                        $now,
                        $actor
                    );
                }
                $menuIds[] = $menuId;
            }

            return $menuIds;
        });

        return array_map(
            fn (int $menuId, int $index): ArrivedMenuInterface => $this->factory->arrived(
                $this->repository->get($menuId),
                1 + count($read[$index]['campaigns']),
                $read[$index]['links']
            ),
            $menuIds,
            array_keys($menuIds)
        );
    }
}
