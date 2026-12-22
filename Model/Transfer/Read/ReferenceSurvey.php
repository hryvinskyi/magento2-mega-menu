<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

use Hryvinskyi\MegaMenu\Model\Reference\PortableReferencesInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat as F;
use Hryvinskyi\MegaMenu\Model\Transfer\KeptAddress;
use Hryvinskyi\MegaMenu\Model\Transfer\ReferenceWalk;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidExportException;

/**
 * Turns every reference of a menu of an export file into this shop's form, and lists those this shop cannot
 *
 * Each reference is read by its kind (`PortableReferenceInterface::import`). One the shop does not have becomes a
 * missing link keyed by the kind and the name the reference gives its thing (`cat:women/outlet`), so the same thing
 * linked twice is one missing link with two places (LinkPlace); a part with no title of its own is passed over in a
 * place. A link counts when it names a thing of a shop, or when this shop does not have what it names; each reference
 * says whether it is one, so what an import keeps of them is counted the same way.
 *
 * A missing link also tells what leaving it out takes with it: the submenu of an item that holds it, a block that
 * cannot work without it. And it tells which items of the bar hold it and stay: each by its title, with the keys of
 * the missing links that take the item away when they are left out themselves.
 *
 * A thing named twice is looked up once within a reading of a file, and a file holds at most so many references,
 * so a file cannot make the shop look up its catalogue without bound.
 *
 * @phpstan-import-type FileMenu from ExportFileReader
 * @phpstan-type Found array{key: string, imported: array<string, string|int>|null, link: bool}
 * @phpstan-type Holder array{title: string, links: list<string>}
 * @phpstan-type Missing array{
 *     kind: string,
 *     label: string,
 *     address: string,
 *     usedIn: list<string>,
 *     submenu: bool,
 *     block: bool,
 *     holders: list<Holder>
 * }
 * @phpstan-type Survey array{references: array<string, Found>, links: int, found: int}
 * @phpstan-type ReadState array{
 *     missing: array<string, Missing>,
 *     known: array<string, array<string, string|int>|null>,
 *     references: int
 * }
 * @phpstan-type Trail array{menu: string, under: list<string>, titles: list<string>, item: string, links: list<string>}
 *     Where a part stands: its menu, what its titles stand under, the titles that lead to it, the title of the item
 *     of the bar that holds it ('' for that item itself, and in a campaign), and the missing links of the parts that
 *     hold it
 */
class ReferenceSurvey
{
    private const TITLE = 't';
    private const ANY_STORE_VIEW = '*';

    /**
     * @param ReferenceWalk $walk
     * @param PortableReferencesInterface $kinds
     * @param KeptAddress $addresses
     * @param PartNeeds $needs
     * @param LinkPlace $places
     */
    public function __construct(
        private readonly ReferenceWalk $walk,
        private readonly PortableReferencesInterface $kinds,
        private readonly KeptAddress $addresses,
        private readonly PartNeeds $needs,
        private readonly LinkPlace $places
    ) {
    }

    /**
     * Survey the references of a menu's regular tree and of its campaigns' changes
     *
     * @param FileMenu $menu
     * @param string $path The place of the menu in the file
     * @param bool $several Whether the file holds other menus, so a place names its menu
     * @param ReadState $read What the reading of the file has found so far; added to
     * @return Survey The reference at each place in the file, and how many links were found
     * @throws InvalidExportException When the file holds more references than a file may
     */
    public function survey(array $menu, string $path, bool $several, array &$read): array
    {
        $survey = ['references' => [], 'links' => 0, 'found' => 0];
        $titlesOf = [];
        $under = $several ? [$menu['name']] : [];
        $trail = ['menu' => $menu['name'], 'under' => $under, 'titles' => [], 'item' => '', 'links' => []];
        foreach ($menu['kids'] as $index => $item) {
            $this->part(
                $item,
                $this->walk->partPath($this->walk->at($this->walk->at($path, F::REGULAR), F::KIDS), $index),
                $trail,
                is_array($item) ? $this->titleOf($item) : '',
                $survey,
                $read,
                $titlesOf
            );
        }
        foreach ($menu['campaigns'] as $index => $campaign) {
            $changesPath = $this->walk->at(
                $this->walk->index($this->walk->at($path, F::CAMPAIGNS), $index),
                F::CHANGES
            );
            $inCampaign = ['under' => [...$under, $campaign['name']]] + $trail;
            foreach ($campaign['changes'] as $changeIndex => $change) {
                if (is_array($change)) {
                    $at = $this->walk->index($changesPath, $changeIndex);
                    $this->change($change, $at, $inCampaign, $titlesOf, $survey, $read);
                }
            }
        }

        return $survey;
    }

    /**
     * Survey a change of a campaign: the part it adds, or the fields it sets
     *
     * @param array<array-key,mixed> $change
     * @param string $path
     * @param Trail $trail
     * @param array<string,list<string>> $titlesOf The titles that lead to each part of the regular tree
     * @param Survey $survey
     * @param ReadState $read
     * @return void
     */
    private function change(
        array $change,
        string $path,
        array $trail,
        array $titlesOf,
        array &$survey,
        array &$read
    ): void {
        $added = $this->walk->addedParts($change);
        $partId = $added === [] ? $change['id'] ?? null : $change['in'] ?? null;
        $trail['titles'] = is_string($partId) ? $titlesOf[$partId] ?? [] : [];
        $addedTitles = [];
        foreach ($added as $member => $part) {
            $this->part($part, $this->walk->partPath($path, $member), $trail, '', $survey, $read, $addedTitles);
        }
        if ($added === []) {
            $fields = array_diff_key($change, array_flip(ReferenceWalk::CHANGE_STRUCTURE));
            $this->fields($fields, array_keys($fields), $path, $trail, $survey, $read);
        }
    }

    /**
     * Survey a part with everything inside it, and note the titles that lead to each part by its identifier
     *
     * @param mixed $part
     * @param string $path
     * @param Trail $trail What holds the part
     * @param string $item The title of the item of the bar the part is, or stands in; '' for none
     * @param Survey $survey
     * @param ReadState $read
     * @param array<string,list<string>> $titlesOf
     * @return void
     */
    private function part(
        mixed $part,
        string $path,
        array $trail,
        string $item,
        array &$survey,
        array &$read,
        array &$titlesOf
    ): void {
        if (!is_array($part)) {
            return;
        }
        $title = $this->titleOf($part);
        if ($title !== '') {
            $trail['titles'][] = $title;
        }
        $id = $part['id'] ?? null;
        if (is_string($id)) {
            $titlesOf[$id] = $trail['titles'];
        }
        $fields = array_diff_key($part, array_flip(ReferenceWalk::PART_STRUCTURE));
        $needed = $this->fields($fields, $this->needs->optional($part), $path, $trail, $survey, $read);
        $kids = $part[F::KIDS] ?? null;
        $block = $this->needs->isBlock($part);
        $submenu = !$block && is_array($kids) && $kids !== [];
        foreach ($needed as $key) {
            if (isset($read['missing'][$key])) {
                $read['missing'][$key] = [
                    'submenu' => $submenu || $read['missing'][$key]['submenu'],
                    'block' => $block || $read['missing'][$key]['block'],
                ] + $read['missing'][$key];
            }
        }
        if (!is_array($kids)) {
            return;
        }
        $trail['item'] = $item;
        array_push($trail['links'], ...$needed);
        foreach ($kids as $index => $kid) {
            $at = $this->walk->partPath($this->walk->at($path, F::KIDS), $index);
            $this->part($kid, $at, $trail, $item, $survey, $read, $titlesOf);
        }
    }

    /**
     * Survey the references among the fields of a part or a change
     *
     * @param array<array-key,mixed> $fields
     * @param list<array-key> $optional The fields the part or the change keeps itself without
     * @param string $path
     * @param Trail $trail
     * @param Survey $survey
     * @param ReadState $read
     * @return list<string> The keys of the missing links it cannot do without
     */
    private function fields(
        array $fields,
        array $optional,
        string $path,
        array $trail,
        array &$survey,
        array &$read
    ): array {
        $needed = [];
        foreach ($fields as $key => $value) {
            $stays = in_array($key, $optional, true);
            $this->walk->map(
                $value,
                $this->walk->at($path, $key),
                function (array $reference, string $at) use ($trail, $stays, &$needed, &$survey, &$read): array {
                    $missing = $this->reference($reference, $at, $trail, $survey, $read);
                    if ($missing !== null && !$stays) {
                        $needed[] = $missing;
                    }

                    return $reference;
                }
            );
        }

        return $needed;
    }

    /**
     * Read one reference
     *
     * @param array<array-key,mixed> $reference
     * @param string $path
     * @param Trail $trail
     * @param Survey $survey
     * @param ReadState $read
     * @return string|null The key of the missing link it is; null when this shop has what it names
     * @throws InvalidExportException
     */
    private function reference(array $reference, string $path, array $trail, array &$survey, array &$read): ?string
    {
        if (++$read['references'] > F::MAX_REFERENCES) {
            throw new InvalidExportException(
                __('The file holds more than %1 links.', F::MAX_REFERENCES),
                $path
            );
        }
        $portable = $this->walk->portable($reference);
        $code = (string)$portable[ReferenceFields::KIND];
        $kind = $this->kinds->portableOf($code);
        $name = $kind->nameOf($portable);
        $key = $code . ':' . $name;
        if ($name === '') {
            $imported = $kind->import($portable);
        } else {
            $imported = array_key_exists($key, $read['known']) ? $read['known'][$key] : $kind->import($portable);
            $read['known'][$key] = $imported;
        }
        $link = $name !== '' || $imported === null;
        $survey['references'][$path] = ['key' => $key, 'imported' => $imported, 'link' => $link];
        if ($link) {
            $survey['links']++;
            $survey['found'] += $imported === null ? 0 : 1;
        }
        if ($imported !== null) {
            return null;
        }
        $read['missing'][$key] ??= [
            'kind' => $code,
            'label' => $name,
            'address' => $this->addresses->of($kind, $portable),
            'usedIn' => [],
            'submenu' => false,
            'block' => false,
            'holders' => [],
        ];
        $place = $this->places->of($trail['menu'], $trail['under'], $trail['titles']);
        if (!in_array($place, $read['missing'][$key]['usedIn'], true)) {
            $read['missing'][$key]['usedIn'][] = $place;
        }
        $holder = ['title' => $trail['item'], 'links' => $trail['links']];
        if ($holder['title'] !== '' && !in_array($holder, $read['missing'][$key]['holders'], true)) {
            $read['missing'][$key]['holders'][] = $holder;
        }

        return $key;
    }

    /**
     * The title a part is typed with: the default one, otherwise the first there is
     *
     * @param array<array-key,mixed> $part
     * @return string '' when it has none
     */
    private function titleOf(array $part): string
    {
        $titles = $part[self::TITLE] ?? null;
        if (!is_array($titles)) {
            return '';
        }
        $default = $titles[self::ANY_STORE_VIEW] ?? null;
        if (is_string($default) && trim($default) !== '') {
            return trim($default);
        }
        foreach ($titles as $title) {
            if (is_string($title) && trim($title) !== '') {
                return trim($title);
            }
        }

        return '';
    }
}
