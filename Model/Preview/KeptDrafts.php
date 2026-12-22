<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Preview;

use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuDesignReaderInterface;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuPlacementFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Preview\KeptDraftsInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;
use Hryvinskyi\MegaMenuApi\Api\Version\DraftContentFactoryInterface;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Math\Random;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Kept drafts in the application cache, as JSON, for fifteen minutes
 *
 * The application cache is written directly, under this engine's own tag and key prefix, and not through a cache
 * type: a type switched off in Cache Management stores nothing, so every preview would answer an expired draft. A
 * flush of the cache loses the kept drafts; the screen keeps its draft again.
 *
 * An entry holds the menu it was kept for, the printed tree, the Design in its stored form and the placement, or
 * none. It is encoded with the JSON serializer, which is the type asked for so that no preference can swap in one
 * that writes PHP objects, and decoded the same way, so nothing kept is ever unserialized into an object. Reading an
 * entry parses the tree and reads the Design again, through the engine's own parser and reader; an entry of another
 * shape, or one they refuse, answers nothing.
 *
 * A token is checked for its shape before it reaches the cache: a token arrives in an address, and a text the cache
 * would refuse as an id answers nothing rather than a failure.
 */
class KeptDrafts implements KeptDraftsInterface
{
    private const CACHE_TAG = 'MEGA_MENU_PREVIEW';
    private const KEY_PREFIX = 'MEGA_MENU_PREVIEW_';
    private const LIFETIME = 900;
    private const TOKEN_LENGTH = 64;
    private const TOKEN_CHARACTERS = Random::CHARS_DIGITS . 'abcdef';
    private const TOKEN = '/^[0-9a-f]{64}$/D';
    private const MENU = 'menu';
    private const TREE = 'tree';
    private const DESIGN = 'design';
    private const PLACEMENT = 'placement';
    private const PLACE = 'place';
    private const STORE_VIEWS = 'storeIds';

    /**
     * @param CacheInterface $cache
     * @param Json $json
     * @param Random $random
     * @param TreeParserInterface $parser
     * @param MenuDesignReaderInterface $designs
     * @param MenuPlacementFactoryInterface $placements
     * @param DraftContentFactoryInterface $contents
     */
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly Json $json,
        private readonly Random $random,
        private readonly TreeParserInterface $parser,
        private readonly MenuDesignReaderInterface $designs,
        private readonly MenuPlacementFactoryInterface $placements,
        private readonly DraftContentFactoryInterface $contents
    ) {
    }

    /**
     * @inheritDoc
     *
     * @throws \Magento\Framework\Exception\LocalizedException When no random token can be drawn
     */
    public function keep(int $menuId, DraftContentInterface $draft, ?string $replacing = null): string
    {
        $placement = $draft->getPlacement();
        $token = $this->random->getRandomString(self::TOKEN_LENGTH, self::TOKEN_CHARACTERS);
        $saved = $this->cache->save(
            (string) $this->json->serialize([
                self::MENU => $menuId,
                self::TREE => $this->parser->print($draft->getTree()),
                self::DESIGN => $draft->getDesign()->toArray(),
                self::PLACEMENT => $placement === null ? null : [
                    self::PLACE => $placement->getPlace(),
                    self::STORE_VIEWS => $placement->getStoreIds(),
                ],
            ]),
            self::KEY_PREFIX . $token,
            [self::CACHE_TAG],
            self::LIFETIME
        );
        if (!$saved) {
            throw new \RuntimeException('Could not store the preview draft.');
        }
        if ($replacing === null || $this->kept($replacing, $menuId) === null) {
            return $token;
        }
        if (!$this->cache->remove(self::KEY_PREFIX . $replacing) && $this->kept($replacing, $menuId) !== null) {
            $this->cache->remove(self::KEY_PREFIX . $token);
            throw new \RuntimeException('Could not replace the preview draft.');
        }

        return $token;
    }

    /**
     * @inheritDoc
     */
    public function contentOf(string $token, int $menuId): ?DraftContentInterface
    {
        $kept = $this->kept($token, $menuId);
        if ($kept === null) {
            return null;
        }
        $placement = $kept[self::PLACEMENT];
        try {
            return $this->contents->create(
                $this->parser->parse($kept[self::TREE]),
                $this->designs->read($kept[self::DESIGN], self::DESIGN),
                $placement === null
                    ? null
                    : $this->placements->create($placement[self::PLACE], $placement[self::STORE_VIEWS])
            );
        } catch (InvalidTreeException | InvalidDesignException) {
            return null;
        }
    }

    /**
     * The entry kept under a token for this menu, or null if missing or malformed
     *
     * The entry can expire or be removed between reads.
     *
     * @phpstan-impure
     * @param string $token
     * @param int $menuId
     * @return array{menu: int, tree: string, design: array<array-key, mixed>,
     *     placement: array{place: string, storeIds: list<int>}|null}|null
     */
    private function kept(string $token, int $menuId): ?array
    {
        if (preg_match(self::TOKEN, $token) !== 1) {
            return null;
        }
        $stored = (string) $this->cache->load(self::KEY_PREFIX . $token);
        if ($stored === '') {
            return null;
        }
        try {
            $kept = $this->json->unserialize($stored);
        } catch (\InvalidArgumentException) {
            return null;
        }
        if (!is_array($kept)) {
            return null;
        }
        $menu = $kept[self::MENU] ?? null;
        $tree = $kept[self::TREE] ?? null;
        $design = $kept[self::DESIGN] ?? null;
        $placement = $this->placement($kept[self::PLACEMENT] ?? null);
        if ($menu !== $menuId || !is_string($tree) || !is_array($design) || $placement === false) {
            return null;
        }

        return [self::MENU => $menu, self::TREE => $tree, self::DESIGN => $design, self::PLACEMENT => $placement];
    }

    /**
     * The placement an entry holds: null for none, false when it is not of the shape keep() writes
     *
     * @param mixed $placement
     * @return array{place: string, storeIds: list<int>}|false|null
     */
    private function placement(mixed $placement): array|false|null
    {
        if ($placement === null) {
            return null;
        }
        $place = is_array($placement) ? $placement[self::PLACE] ?? null : null;
        $storeIds = is_array($placement) ? $placement[self::STORE_VIEWS] ?? null : null;
        if (!is_string($place) || !is_array($storeIds) || !array_is_list($storeIds)) {
            return false;
        }
        $whole = array_values(array_filter($storeIds, 'is_int'));
        if (count($whole) !== count($storeIds)) {
            return false;
        }

        return [self::PLACE => $place, self::STORE_VIEWS => $whole];
    }
}
