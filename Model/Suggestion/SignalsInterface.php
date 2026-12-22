<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenu\Model\Suggestion\Search\SearchEvidence;

/**
 * The numbers a shop has about a menu in one store view
 *
 * - `hits` counts the clicks by item of the bar, `destinations` by the link that was followed. `lasting` holds the
 *   parts that stood in the bar since the first day counted.
 * - A category carries the term it was searched for most, how often, and where those searches began: category ID →
 *   searches, 0 for a page of no category. Without such a term it has '' and 0.
 * - `terms` are the terms searched for often enough to be shown to a person or handed to a model, the most searched
 *   first, each with the category it names. `read` counts every term that was kept, shown or not.
 * - `languages` are the locales of the shop's store views by their codes.
 * - `clicked` is read for a first draft only: the links of the menu in the header now.
 *
 * @phpstan-import-type Term from SearchEvidence
 * @phpstan-type Category array{id:int,parent:int,name:string,products:int,hidden:bool,searches:int,term:string,
 *     origins:array<int,int>}
 * @phpstan-type Evidence array{from:string,to:string,hits:array<int|string,int>,
 *     lasting:array<string,true>,destinations:array<int|string,int>,locale:string,defaultLocale:string,languages:array<string,string>,
 *     code:string,root:int,categories:list<Category>,terms:list<Term>,read:array{terms:int,searches:int},
 *     clicked?:list<array{title:string,clicks:int}>}
 */
interface SignalsInterface
{
    /**
     * Read aggregate shop evidence for one menu and store view.
     *
     * @param int $menuId
     * @param int $storeId
     * @return Evidence
     */
    public function read(int $menuId, int $storeId): array;
}
