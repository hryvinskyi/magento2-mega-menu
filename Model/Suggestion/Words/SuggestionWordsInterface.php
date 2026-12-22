<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

use Hryvinskyi\MegaMenu\Model\Suggestion\Candidates;

/**
 * What one kind of suggestion says to the person who answers it
 *
 * @phpstan-import-type Pending from Candidates
 * @phpstan-type Step array{icon:'add'|'edit'|'info'|'remove',text:string}
 * @phpstan-type Words array{title:string,reason:string,note:string,steps:list<Step>,
 *     labels?:array{current:string,proposed:string},done:string,letters?:string,longest?:bool}
 */
interface SuggestionWordsInterface
{
    /**
     * Get the names of the facts the sentences are made from
     *
     * @return list<string> A suggestion that lacks one of them cannot be said, and is not shown
     */
    public function facts(): array;

    /**
     * Say a suggestion in the reader's language
     *
     * @param Pending $row
     * @param string $view The name of the store view it is for
     * @return Words `done` is what happened once it was accepted, '' where the reader's own answer decides that
     */
    public function of(array $row, string $view): array;
}
