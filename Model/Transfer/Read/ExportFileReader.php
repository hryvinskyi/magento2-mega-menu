<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Read;

use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenu\Model\Menu\MenuCode;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Menu\MenuName;
use Hryvinskyi\MegaMenu\Model\Transfer\ExportFormat as F;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidExportException;
use Hryvinskyi\MegaMenuApi\Api\Exception\MenuRefusedException;
use Hryvinskyi\MegaMenuApi\Api\Exception\NotAMenuExportException;
use Hryvinskyi\MegaMenuApi\Api\MenuImportInterface;

/**
 * Reads the members of an export file strictly; the trees inside are left to the reading of references and the
 * tree parser
 *
 * A file arrives from outside, so nothing of it is trusted for being in it. Its size is measured before it is
 * decoded; it is decoded with a depth limit and with errors thrown; a member the format does not have is refused.
 * The identifier of a menu is worked out from the file's by the identifier rule, never taken as written. `shop` is
 * passed on only when it is a plain host name — letters, digits, dots and hyphens, 1 to 253 characters, the longest a
 * host name can be — and `exported_at` only when it is an instant in the export's own format; anything else is passed
 * on as '' and is no fault of the file, so a file without them still reads. A refusal names a place in the file and,
 * for a file that is no export, the member it starts with (cut to 64 characters), and nothing else of the file.
 *
 * @phpstan-type FileShape array{menus: list<FileMenu>, shop: string, exportedAt: string}
 * @phpstan-type FileCampaign array{name: string, startsAt: string|null, endsAt: string|null, changes: list<mixed>}
 * @phpstan-type FileMenu array{
 *     code: string,
 *     name: string,
 *     place: string,
 *     design: MenuDesignInterface,
 *     regular: array<array-key, mixed>,
 *     kids: list<mixed>,
 *     campaigns: list<FileCampaign>
 * }
 */
class ExportFileReader
{
    private const FILE_MEMBERS = [F::MARKER, F::SHOP, F::EXPORTED_AT, F::MENUS];
    private const MENU_MEMBERS = [F::CODE, F::NAME, F::PLACE, F::DESIGN, F::REGULAR, F::CAMPAIGNS];
    private const CAMPAIGN_MEMBERS = [F::NAME, F::STARTS_AT, F::ENDS_AT, F::CHANGES];
    private const PLACES = [MenuInterface::PLACE_HEADER, MenuInterface::PLACE_MANUAL];
    private const NAMED_LENGTH = 64;
    private const INSTANT = '/^(\d{4})-(\d{2})-(\d{2}) (\d{2}):(\d{2}):(\d{2})$/D';
    private const HOST = '/^[A-Za-z0-9.-]{1,253}$/D';

    /**
     * @param MenuCode $codes
     * @param MenuName $names
     * @param MenuDesignReader $designs
     */
    public function __construct(
        private readonly MenuCode $codes,
        private readonly MenuName $names,
        private readonly MenuDesignReader $designs
    ) {
    }

    /**
     * Read the menus of a file, and where and when it was exported
     *
     * @param string $json
     * @return FileShape
     * @throws NotAMenuExportException
     * @throws InvalidExportException
     */
    public function read(string $json): array
    {
        $document = $this->decoded($json);
        $first = array_key_first($document);
        if ($first !== F::MARKER) {
            $named = mb_substr((string)$first, 0, self::NAMED_LENGTH);
            throw new NotAMenuExportException(
                $named === ''
                    ? __('This file is not a menu export.')
                    : __('This file is not a menu export: it starts with "%1".', $named),
                $named
            );
        }
        $format = $document[F::MARKER];
        if (!is_int($format) || $format < 1) {
            throw new InvalidExportException(__('The file names no number of its format.'), F::MARKER);
        }
        if ($format > F::VERSION) {
            throw new InvalidExportException(__('The file was written by a newer version of the module.'), F::MARKER);
        }
        $this->only($document, self::FILE_MEMBERS, '');
        $menus = $this->list($document, F::MENUS, '', F::MAX_MENUS);
        if ($menus === []) {
            throw new InvalidExportException(__('The file holds no menu.'), F::MENUS);
        }
        $read = [];
        foreach ($menus as $index => $menu) {
            $read[] = $this->menu($menu, sprintf('%s[%d]', F::MENUS, $index));
        }
        $shop = $document[F::SHOP] ?? null;
        $exportedAt = $document[F::EXPORTED_AT] ?? null;

        return [
            'menus' => $read,
            'shop' => is_string($shop) && preg_match(self::HOST, $shop) === 1 ? $shop : '',
            'exportedAt' => is_string($exportedAt) && $this->isInstant($exportedAt) ? $exportedAt : '',
        ];
    }

    /**
     * The decoded file: an object
     *
     * @param string $json
     * @return array<array-key, mixed>
     * @throws NotAMenuExportException
     */
    private function decoded(string $json): array
    {
        if (strlen($json) > MenuImportInterface::MAX_BYTES) {
            throw new NotAMenuExportException(
                __(
                    'The file is larger than %1 MB, so it is not a menu export.',
                    MenuImportInterface::MAX_BYTES / 1024 / 1024
                ),
                ''
            );
        }
        try {
            $document = json_decode($json, true, F::MAX_DEPTH, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new NotAMenuExportException(
                $e->getCode() === JSON_ERROR_DEPTH
                    ? __('The file nests deeper than %1 levels, so it is not a menu export.', F::MAX_DEPTH)
                    : __('The file is not JSON, so it is not a menu export.'),
                '',
                $e
            );
        }
        if (!is_array($document) || ($document !== [] && array_is_list($document))) {
            throw new NotAMenuExportException(__('This file is not a menu export.'), '');
        }

        return $document;
    }

    /**
     * One menu of the file
     *
     * @param mixed $menu
     * @param string $path
     * @return FileMenu
     * @throws InvalidExportException
     */
    private function menu(mixed $menu, string $path): array
    {
        $menu = $this->object($menu, $path);
        $this->only($menu, self::MENU_MEMBERS, $path);
        $code = $this->text($menu, F::CODE, $path);
        $name = $this->name($menu, $path);
        $place = $this->text($menu, F::PLACE, $path);
        if (!in_array($place, self::PLACES, true)) {
            throw new InvalidExportException(
                __('A menu in the file is placed neither in the header nor by hand.'),
                $this->at($path, F::PLACE)
            );
        }
        $regularPath = $this->at($path, F::REGULAR);
        $regular = $this->object($this->required($menu, F::REGULAR, $path), $regularPath);
        $kids = $this->list($regular, F::KIDS, $regularPath, PHP_INT_MAX);
        $campaignsPath = $this->at($path, F::CAMPAIGNS);
        $campaigns = [];
        foreach ($this->list($menu, F::CAMPAIGNS, $path, F::MAX_CAMPAIGNS) as $index => $campaign) {
            $campaigns[] = $this->campaign($campaign, sprintf('%s[%d]', $campaignsPath, $index));
        }

        return [
            'code' => $this->codes->fromName($code),
            'name' => $name,
            'place' => $place,
            'design' => $this->design($menu, $path),
            'regular' => $regular,
            'kids' => $kids,
            'campaigns' => $campaigns,
        ];
    }

    /**
     * One campaign of a menu: it has both dates or neither, and a campaign with neither has no dates at all
     *
     * @param mixed $campaign
     * @param string $path
     * @return FileCampaign
     * @throws InvalidExportException
     */
    private function campaign(mixed $campaign, string $path): array
    {
        $campaign = $this->object($campaign, $path);
        $this->only($campaign, self::CAMPAIGN_MEMBERS, $path);
        $name = $this->name($campaign, $path);
        $dated = array_key_exists(F::STARTS_AT, $campaign) || array_key_exists(F::ENDS_AT, $campaign);
        $startsAt = $dated ? $this->instant($campaign, F::STARTS_AT, $path) : null;
        $endsAt = $dated ? $this->instant($campaign, F::ENDS_AT, $path) : null;
        if ($startsAt !== null && $endsAt !== null && strcmp($endsAt, $startsAt) <= 0) {
            throw new InvalidExportException(
                __('A campaign in the file ends before it starts.'),
                $this->at($path, F::ENDS_AT)
            );
        }

        return [
            'name' => $name,
            'startsAt' => $startsAt,
            'endsAt' => $endsAt,
            'changes' => $this->list($campaign, F::CHANGES, $path, PHP_INT_MAX),
        ];
    }

    /**
     * A name as a menu or a campaign keeps it: 1 to 255 characters once the spaces around it are taken off
     *
     * @param array<array-key,mixed> $object
     * @param string $path
     * @return string
     * @throws InvalidExportException
     */
    private function name(array $object, string $path): string
    {
        try {
            return $this->names->checked($this->text($object, F::NAME, $path));
        } catch (MenuRefusedException) {
            throw new InvalidExportException(
                __('A name in the file is empty or longer than %1 characters.', MenuName::MAX_LENGTH),
                $this->at($path, F::NAME)
            );
        }
    }

    /**
     * A menu's Design, read as strictly as a stored one: a key it does not have is refused
     *
     * @param array<array-key,mixed> $menu
     * @param string $path
     * @return MenuDesignInterface
     * @throws InvalidExportException
     */
    private function design(array $menu, string $path): MenuDesignInterface
    {
        $at = $this->at($path, F::DESIGN);
        try {
            return $this->designs->read($this->object($this->required($menu, F::DESIGN, $path), $at), $at);
        } catch (InvalidDesignException $fault) {
            throw new InvalidExportException(__('The Design of a menu has a fault.'), $fault->getPath());
        }
    }

    /**
     * An instant written `Y-m-d H:i:s` that the calendar has
     *
     * @param array<array-key,mixed> $object
     * @param string $key
     * @param string $path
     * @return string
     * @throws InvalidExportException
     */
    private function instant(array $object, string $key, string $path): string
    {
        $instant = $this->text($object, $key, $path);
        if (!$this->isInstant($instant)) {
            throw new InvalidExportException(
                __('A date in the file is not written as year-month-day hours:minutes:seconds.'),
                $this->at($path, $key)
            );
        }

        return $instant;
    }

    /**
     * Whether a text is an instant written `Y-m-d H:i:s` that the calendar has
     *
     * @param string $instant
     * @return bool
     */
    private function isInstant(string $instant): bool
    {
        return preg_match(self::INSTANT, $instant, $part) === 1
            && checkdate((int)$part[2], (int)$part[3], (int)$part[1])
            && (int)$part[4] < 24 && (int)$part[5] < 60 && (int)$part[6] < 60;
    }

    /**
     * Refuse a member the format does not have
     *
     * @param array<array-key,mixed> $object
     * @param list<string> $members
     * @param string $path
     * @return void
     * @throws InvalidExportException
     */
    private function only(array $object, array $members, string $path): void
    {
        foreach (array_keys($object) as $key) {
            if (!in_array($key, $members, true)) {
                throw new InvalidExportException(
                    __('The file has a member its format does not have.'),
                    $this->at($path, $key)
                );
            }
        }
    }

    /**
     * A member the format requires
     *
     * @param array<array-key,mixed> $object
     * @param string $key
     * @param string $path
     * @return mixed
     * @throws InvalidExportException
     */
    private function required(array $object, string $key, string $path): mixed
    {
        if (!array_key_exists($key, $object)) {
            throw new InvalidExportException(
                __('A member the format requires is missing.'),
                $this->at($path, $key)
            );
        }

        return $object[$key];
    }

    /**
     * A text member
     *
     * @param array<array-key,mixed> $object
     * @param string $key
     * @param string $path
     * @return string
     * @throws InvalidExportException
     */
    private function text(array $object, string $key, string $path): string
    {
        $value = $this->required($object, $key, $path);
        if (!is_string($value)) {
            $this->wrongType($this->at($path, $key));
        }

        return $value;
    }

    /**
     * A list member of at most so many entries
     *
     * @param array<array-key,mixed> $object
     * @param string $key
     * @param string $path
     * @param int $max
     * @return list<mixed>
     * @throws InvalidExportException
     */
    private function list(array $object, string $key, string $path, int $max): array
    {
        $value = $this->required($object, $key, $path);
        if (!is_array($value) || !array_is_list($value)) {
            $this->wrongType($this->at($path, $key));
        }
        if (count($value) > $max) {
            throw new InvalidExportException(__('The file holds more than %1 of these.', $max), $this->at($path, $key));
        }

        return $value;
    }

    /**
     * An object
     *
     * @param mixed $value
     * @param string $path
     * @return array<array-key, mixed>
     * @throws InvalidExportException
     */
    private function object(mixed $value, string $path): array
    {
        if (!is_array($value) || ($value !== [] && array_is_list($value))) {
            $this->wrongType($path);
        }

        return $value;
    }

    /**
     * Refuse a member of the wrong type
     *
     * @param string $path
     * @return never
     * @throws InvalidExportException
     */
    private function wrongType(string $path): never
    {
        throw new InvalidExportException(__('A member of the file has the wrong type.'), $path);
    }

    /**
     * The place of a member, its name cut to the length a refusal may name
     *
     * @param string $path
     * @param int|string $key
     * @return string
     */
    private function at(string $path, int|string $key): string
    {
        $key = mb_substr((string)$key, 0, self::NAMED_LENGTH);

        return $path === '' ? $key : $path . '.' . $key;
    }
}
