<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\SuggestionsInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeChangesInterface;
use Hryvinskyi\MegaMenuApi\Api\TreeParserInterface;

/**
 * A suggestion as it is kept until somebody answers it
 *
 * Its sentences are not kept: they are made for each reader from the names, the numbers and the lists it rests on,
 * and `reasonKey` says by which words.
 *
 * @phpstan-import-type Item from SuggestionsInterface
 * @phpstan-type Facts array{texts:array<string,string>,numbers:array<string,int>,lists:array<string,list<string>>}
 * @phpstan-type Pending array{item:Item,changes:string,value:int,total:int,reasonKey:string,facts:Facts,
 *   locale?:string,code?:string}
 */
class Candidates
{
    /**
     * @param TreeParserInterface $parser
     * @param TreeChangesInterface $changes
     */
    public function __construct(
        private readonly TreeParserInterface $parser,
        private readonly TreeChangesInterface $changes
    ) {
    }

    /**
     * Apply each reviewed change, preserving titles in other store views.
     *
     * @param TreeInterface $tree
     * @param list<Pending> $rows
     * @param string $code
     * @param string|null $text
     * @return TreeInterface
     */
    public function apply(TreeInterface $tree, array $rows, string $code, ?string $text): TreeInterface
    {
        foreach ($rows as $row) {
            $item = $row['item'];
            $changes = $row['changes'];
            if ($item['kind'] !== 'structure') {
                $part = $tree->find($item['target']) ?? throw new \DomainException();
                $titles = $part->getValues()->texts('t');
                $title = trim($text ?? $item['proposed']);
                if ($title === '' || mb_strlen($title) > 120 || preg_match('/[<>\p{Cc}]/u', $title) !== 0) {
                    throw new \DomainException();
                }
                $titles[$code] = $title;
                $changes = json_encode([['op' => 'set', 'id' => $item['target'], 't' => $titles]], JSON_THROW_ON_ERROR);
            }
            $tree = $this->checked($tree, $changes);
        }
        return $tree;
    }

    /**
     * A campaign can skip an inapplicable change. A review must show and apply every change.
     *
     * @param TreeInterface $tree
     * @param string $changes
     * @return TreeInterface
     */
    public function checked(TreeInterface $tree, string $changes): TreeInterface
    {
        $operations = $this->parser->parseChanges($changes);
        if ($operations === []) {
            throw new \DomainException();
        }
        foreach ($operations as $operation) {
            $after = $this->changes->apply($tree, [$operation]);
            if ($this->parser->print($after) === $this->parser->print($tree)) {
                throw new \DomainException();
            }
            $tree = $after;
        }
        return $this->parser->parse($this->parser->print($tree));
    }
}
