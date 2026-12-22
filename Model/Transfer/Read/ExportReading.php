<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

use Hryvinskyi\MegaMenu\Model\Transfer\Choice\MissingLinkChoiceInterface;
use Hryvinskyi\MegaMenu\Model\Transfer\Choice\MissingLinkChoices;
use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat as F;
use Hryvinskyi\MegaMenu\Model\Transfer\TransferFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ImportPreviewInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidExportException;
use Hryvinskyi\MegaMenuApi\Api\Exception\NotAMenuExportException;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * Reads an export file whole: what the preview shows, and the trees an import stores with the choices made
 *
 * The preview and the import both read through here, so they refuse the same files and agree on every figure. The
 * file is first read with every missing link kept as an address wherever it can be: that reading proves the trees
 * parse and tells which addresses an import would really keep, so the preview offers no address the import would
 * not keep. Then it is read again with the choices made; a missing link without a choice is left out.
 *
 * A menu read with the choices made says how many links stand in it, in its draft and in its campaigns' changes,
 * counted as the preview counts the file's: a link kept as an address stands, a reference that became "no link" and
 * every one inside a part that was left out do not.
 *
 * @phpstan-import-type FileMenu from ExportFileReader
 * @phpstan-import-type Survey from ReferenceSurvey
 * @phpstan-import-type Missing from ReferenceSurvey
 * @phpstan-type ReadCampaign array{
 *     name: string,
 *     startsAt: string|null,
 *     endsAt: string|null,
 *     changes: list<ChangeInterface>
 * }
 * @phpstan-type ReadMenu array{
 *     code: string,
 *     name: string,
 *     place: string,
 *     design: MenuDesignInterface,
 *     draft: TreeInterface,
 *     campaigns: list<ReadCampaign>,
 *     links: int
 * }
 */
class ExportReading
{
    /**
     * @param ExportFileReader $files
     * @param ReferenceSurvey $survey
     * @param ImportedTree $trees
     * @param MissingLinkChoices $choices
     * @param TransferFactoryInterface $factory
     */
    public function __construct(
        private readonly ExportFileReader $files,
        private readonly ReferenceSurvey $survey,
        private readonly ImportedTree $trees,
        private readonly MissingLinkChoices $choices,
        private readonly TransferFactoryInterface $factory
    ) {
    }

    /**
     * Read a file
     *
     * @param string $json
     * @param array<string,MissingLinkChoice> $choices By the key of each missing link
     * @return array{preview: ImportPreviewInterface, menus: list<ReadMenu>}
     * @throws NotAMenuExportException
     * @throws InvalidExportException
     */
    public function read(string $json, array $choices): array
    {
        $header = $this->files->read($json);
        $file = $header['menus'];
        $read = ['missing' => [], 'known' => [], 'references' => 0];
        $surveys = [];
        foreach ($file as $index => $menu) {
            $surveys[$index] = $this->survey->survey($menu, $this->menuPath($index), count($file) > 1, $read);
        }
        $missing = $read['missing'];
        $keep = $this->choices->get(MissingLinkChoice::KeepAddress);
        $offered = [];
        $previews = [];
        $menus = [];
        foreach ($file as $index => $menu) {
            $references = $surveys[$index]['references'];
            $everyAddress = $this->decided(
                $references,
                $missing,
                static fn (string $key): MissingLinkChoiceInterface => $keep
            );
            foreach ($this->built($menu, $this->menuPath($index), $everyAddress)['kept'] as $source) {
                $offered[$references[$source]['key']] = true;
            }
            $chosen = $this->decided(
                $references,
                $missing,
                fn (string $key): MissingLinkChoiceInterface => $this->choices->get(
                    $choices[$key] ?? MissingLinkChoice::LeaveOut
                )
            );
            $built = $this->built($menu, $this->menuPath($index), $chosen);
            $menus[] = $built['menu'] + [
                'links' => count(array_filter(
                    $built['placed'],
                    static fn (string $place): bool => $references[$place]['link'] ?? false
                )),
            ];
            $previews[] = $this->factory->menu(
                $menu['name'],
                $menu['code'],
                [(string)__('Regular menu'), ...array_column($menu['campaigns'], 'name')],
                array_column(
                    array_filter($menu['campaigns'], static fn (array $campaign): bool => $campaign['startsAt'] !== null),
                    'name'
                ),
                count($menu['kids']),
                count(array_filter($menu['kids'], fn (mixed $part): bool => $this->holdsParts($part))),
                $surveys[$index]['links'],
                $surveys[$index]['found']
            );
        }

        return [
            'preview' => $this->factory->preview(
                $previews,
                $this->missingLinks($missing, $offered),
                $header['shop'],
                $header['exportedAt']
            ),
            'menus' => $menus,
        ];
    }

    /**
     * What stands in place of each reference: this shop's form of it, or what the choice for it puts there
     *
     * @param array<string,array{key:string,imported:array<string,string|int>|null,link:bool}> $references
     * @param array<string,Missing> $missing
     * @param callable(string):MissingLinkChoiceInterface $choiceFor
     * @return array{references: array<string, array<string,string|int>|null>, chosen: array<string, true>}
     */
    private function decided(array $references, array $missing, callable $choiceFor): array
    {
        $decided = ['references' => [], 'chosen' => []];
        foreach ($references as $path => $reference) {
            if ($reference['imported'] !== null) {
                $decided['references'][$path] = $reference['imported'];
                continue;
            }
            $standing = $choiceFor($reference['key'])->replacement($missing[$reference['key']]['address'] ?? '');
            $decided['references'][$path] = $standing;
            if ($standing !== null) {
                $decided['chosen'][$path] = true;
            }
        }

        return $decided;
    }

    /**
     * A menu built in this shop's form
     *
     * @param FileMenu $menu
     * @param string $path
     * @param array{references:array<string,array<string,string|int>|null>,chosen:array<string,true>} $decided
     * @return array{
     *     menu: array{
     *         code: string,
     *         name: string,
     *         place: string,
     *         design: MenuDesignInterface,
     *         draft: TreeInterface,
     *         campaigns: list<ReadCampaign>
     *     },
     *     kept: list<string>,
     *     placed: list<string>
     * } The menu; the places of the references a choice put in place that stand in it; the places of every
     *     reference that stands in it
     * @throws InvalidExportException
     */
    private function built(array $menu, string $path, array $decided): array
    {
        $tree = $this->trees->tree(
            $menu['regular'],
            $path . '.' . F::REGULAR,
            $decided['references'],
            $decided['chosen']
        );
        $kept = $tree['kept'];
        $placed = $tree['placed'];
        $campaigns = [];
        foreach ($menu['campaigns'] as $index => $campaign) {
            $changes = $this->trees->changes(
                $campaign['changes'],
                sprintf('%s.%s[%d].%s', $path, F::CAMPAIGNS, $index, F::CHANGES),
                $decided['references'],
                $decided['chosen'],
                $tree['order']
            );
            array_push($kept, ...$changes['kept']);
            array_push($placed, ...$changes['placed']);
            $campaigns[] = [
                'name' => $campaign['name'],
                'startsAt' => $campaign['startsAt'],
                'endsAt' => $campaign['endsAt'],
                'changes' => $changes['changes'],
            ];
        }

        return [
            'menu' => [
                'code' => $menu['code'],
                'name' => $menu['name'],
                'place' => $menu['place'],
                'design' => $menu['design'],
                'draft' => $tree['tree'],
                'campaigns' => $campaigns,
            ],
            'kept' => $kept,
            'placed' => $placed,
        ];
    }

    /**
     * The missing links of the file, each offering its address only when an import keeps it somewhere
     *
     * @param array<string,Missing> $missing
     * @param array<string,true> $offered
     * @return list<MissingLinkInterface>
     */
    private function missingLinks(array $missing, array $offered): array
    {
        $links = [];
        foreach ($missing as $key => $link) {
            $address = isset($offered[$key]) ? $link['address'] : '';
            $links[] = $this->factory->missingLink(
                $key,
                ['address' => $address] + $link,
                $this->choices->suggested($link['kind'], $address)
            );
        }

        return $links;
    }

    /**
     * Whether a part of the bar holds parts: it has a submenu
     *
     * @param mixed $part
     * @return bool
     */
    private function holdsParts(mixed $part): bool
    {
        $kids = is_array($part) ? $part[F::KIDS] ?? null : null;

        return is_array($kids) && $kids !== [];
    }

    /**
     * The place of a menu in the file
     *
     * @param int $index
     * @return string
     */
    private function menuPath(int $index): string
    {
        return sprintf('%s[%d]', F::MENUS, $index);
    }
}
