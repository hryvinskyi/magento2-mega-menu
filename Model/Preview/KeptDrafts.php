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
use Hryvinskyi\StorefrontPreview\Api\KeptDraftsInterface as KeptTextsInterface;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Kept drafts of a menu, as the text the storefront's preview keeps for fifteen minutes
 *
 * The preview's own keeper draws the token, holds the text for one menu and forgets it. This class writes that text
 * and reads it: the printed tree, the Design in its stored form and the placement, or none, as JSON. The JSON
 * serializer is the type asked for, so that no preference can swap in one that writes PHP objects, and nothing kept
 * is ever unserialized into an object. Reading a draft parses the tree and reads the Design again, through the
 * engine's own parser and reader; a text of another shape, or one they refuse, answers nothing.
 */
class KeptDrafts implements KeptDraftsInterface
{
    /**
     * What the keeper calls a menu among the subjects drafts are kept of
     */
    private const SUBJECT_TYPE = 'mega_menu';
    private const TREE = 'tree';
    private const DESIGN = 'design';
    private const PLACEMENT = 'placement';
    private const PLACE = 'place';
    private const STORE_VIEWS = 'storeIds';

    /**
     * @param KeptTextsInterface $texts
     * @param Json $json
     * @param TreeParserInterface $parser
     * @param MenuDesignReaderInterface $designs
     * @param MenuPlacementFactoryInterface $placements
     * @param DraftContentFactoryInterface $contents
     */
    public function __construct(
        private readonly KeptTextsInterface $texts,
        private readonly Json $json,
        private readonly TreeParserInterface $parser,
        private readonly MenuDesignReaderInterface $designs,
        private readonly MenuPlacementFactoryInterface $placements,
        private readonly DraftContentFactoryInterface $contents
    ) {
    }

    /**
     * @inheritDoc
     */
    public function keep(int $menuId, DraftContentInterface $draft, ?string $replacing = null): string
    {
        $placement = $draft->getPlacement();
        $text = (string) $this->json->serialize([
            self::TREE => $this->parser->print($draft->getTree()),
            self::DESIGN => $draft->getDesign()->toArray(),
            self::PLACEMENT => $placement === null ? null : [
                self::PLACE => $placement->getPlace(),
                self::STORE_VIEWS => $placement->getStoreIds(),
            ],
        ]);

        return $this->texts->keep(self::SUBJECT_TYPE, $menuId, $text, $replacing);
    }

    /**
     * @inheritDoc
     */
    public function contentOf(string $token, int $menuId): ?DraftContentInterface
    {
        $text = $this->texts->textOf(self::SUBJECT_TYPE, $menuId, $token);
        $kept = $text === null ? null : $this->read($text);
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
     * What a kept text holds, or null when it is not of the shape keep() writes
     *
     * @param string $text
     * @return array{tree: string, design: array<array-key, mixed>,
     *     placement: array{place: string, storeIds: list<int>}|null}|null
     */
    private function read(string $text): ?array
    {
        try {
            $kept = $this->json->unserialize($text);
        } catch (\InvalidArgumentException) {
            return null;
        }
        if (!is_array($kept)) {
            return null;
        }
        $tree = $kept[self::TREE] ?? null;
        $design = $kept[self::DESIGN] ?? null;
        $placement = $this->placement($kept[self::PLACEMENT] ?? null);
        if (!is_string($tree) || !is_array($design) || $placement === false) {
            return null;
        }

        return [self::TREE => $tree, self::DESIGN => $design, self::PLACEMENT => $placement];
    }

    /**
     * The placement a kept text holds: null for none, false when it is not of the shape keep() writes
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
