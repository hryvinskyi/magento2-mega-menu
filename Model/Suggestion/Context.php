<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion;

use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Suggestion\ProviderInterface;

/**
 * Chooses what a provider is told: names, titles, search terms and counts, bounded, and nothing about a person
 *
 * @phpstan-import-type Evidence from SignalsInterface
 * @phpstan-import-type Context from ProviderInterface as Input
 * @phpstan-type Source array{text:string,language:string,shown:bool}
 */
class Context
{
    private const MOST = 100;

    /** The kinds of link that have no name of their own to show where no title is typed. */
    private const NAMELESS = ['', 'none', 'url'];

    /**
     * Include today and the previous twenty-nine calendar days.
     *
     * @param \DateTimeImmutable $today
     * @return array{string,string}
     */
    public function window(\DateTimeImmutable $today): array
    {
        return [$today->modify('-29 days')->format('Y-m-d'), $today->format('Y-m-d')];
    }

    /**
     * Select bounded labels, complete panel memberships and aggregate counts.
     *
     * @param TreeInterface $draft
     * @param TreeInterface $base
     * @param Evidence $facts
     * @param bool $initial
     * @param bool $translate
     * @param bool $wording
     * @param (callable(string):bool)|null $eligible
     * @param array<string,list<int>> $members
     * @return Input
     */
    public function build(
        TreeInterface $draft,
        TreeInterface $base,
        array $facts,
        bool $initial,
        bool $translate,
        bool $wording,
        ?callable $eligible = null,
        array $members = []
    ): array {
        $categories = [];
        $names = [];
        foreach ($facts['categories'] as $category) {
            if (!$category['hidden'] && count($categories) < self::MOST && $this->safe($category['name'])) {
                $names[$category['id']] = $category['name'];
                $categories[] = ['id' => $category['id'], 'name' => $category['name'],
                    'products' => $category['products'], 'searches' => $category['searches']];
            }
        }
        $locale = $facts['locale'];
        $destinations = $facts['destinations'];
        $titles = [];
        foreach ($initial ? [] : $draft->getIds() as $key) {
            $values = $draft->find($key)?->getValues();
            if ($values === null) {
                continue;
            }
            $typed = $values->texts('t');
            $link = $values->child('link');
            $source = $this->source($typed, $link->text('k'), $facts);
            $title = [trim($typed[$facts['code']] ?? ''), trim($typed['*'] ?? ''),
                $link->text('k') === 'cat' ? ($names[$link->number('id')] ?? '') : ''];
            $text = $source['text'] ?? array_values(array_filter($title, static fn (string $of): bool => $of !== ''))[0]
                ?? '';
            if (!$this->safe($text) || !($source !== null ? $translate : $wording)) {
                continue;
            }
            $action = $source !== null ? 'translation' : 'title';
            if ($eligible !== null && !$eligible(hash('sha256', $action . ':' . $key))) {
                continue;
            }
            $titles[] = ['key' => $key, 'text' => $text, 'translate' => $source !== null,
                'clicks' => $destinations[$key] ?? 0]
                + ($source === null ? [] : ['language' => $source['language'], 'shown' => $source['shown']]);
            if (count($titles) === self::MOST) {
                break;
            }
        }
        $panels = [];
        foreach ($initial || !$wording ? [] : $base->getIds() as $key) {
            $ids = $members[$key] ?? [];
            if (count($ids) < 2 || count($ids) > 40 || array_diff($ids, array_keys($names)) !== []
                || ($eligible !== null && !$eligible(hash('sha256', 'regroup:' . $key)))) {
                continue;
            }
            $panels[] = ['key' => $key, 'categories' => $ids];
            if (count($panels) === 10) {
                break;
            }
        }
        $terms = $this->terms($facts);
        $clicked = $initial ? array_slice(array_values(array_filter(
            $facts['clicked'] ?? [],
            fn (array $link): bool => $this->safe($link['title'])
        )), 0, self::MOST) : [];

        return compact('locale', 'initial', 'translate', 'wording', 'categories', 'titles', 'panels', 'terms')
            + ($clicked === [] ? [] : ['clicked' => $clicked]);
    }

    /**
     * Get the title a missing translation is made from
     *
     * @param array<string,string> $typed
     * @param string $link The kind of link the title belongs to, '' for a part that links nowhere
     * @param Evidence $facts
     * @return Source|null Null when the store view shows a title in its own language, or a name it is given
     */
    private function source(array $typed, string $link, array $facts): ?array
    {
        $own = explode('_', $facts['locale'])[0];
        if (trim($typed[$facts['code']] ?? '') !== '') {
            return null;
        }
        $everywhere = trim($typed['*'] ?? '');
        if ($everywhere !== '') {
            return explode('_', $facts['defaultLocale'])[0] === $own
                ? null
                : ['text' => $everywhere, 'language' => $facts['defaultLocale'], 'shown' => true];
        }
        foreach (in_array($link, self::NAMELESS, true) ? $typed : [] as $code => $title) {
            $language = $facts['languages'][$code] ?? '';
            if (trim($title) !== '' && $language !== '' && explode('_', $language)[0] !== $own) {
                return ['text' => trim($title), 'language' => $language, 'shown' => false];
            }
        }

        return null;
    }

    /**
     * Number the search terms a provider may hear of
     *
     * @param Evidence $facts
     * @return list<array{id:int,text:string,searches:int,named:bool}>
     */
    private function terms(array $facts): array
    {
        $terms = [];
        foreach ($facts['terms'] as $term) {
            if (count($terms) < self::MOST && $this->safe($term['term'])) {
                $terms[] = ['id' => count($terms) + 1, 'text' => $term['term'], 'searches' => $term['searches'],
                    'named' => $term['category'] !== 0];
            }
        }

        return $terms;
    }

    /**
     * Exclude contact details, addresses and markup from labels and terms.
     *
     * @param string $label
     * @return bool
     */
    private function safe(string $label): bool
    {
        return trim($label) !== '' && mb_strlen($label) <= 120
            && preg_match('~[<>\p{Cc}@]|://|www\.|\d{7}|(?:api[_ -]?key|password|token)\s*[:=]~iu', $label) === 0;
    }
}
