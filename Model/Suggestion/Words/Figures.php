<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Suggestion\Words;

use Magento\Framework\Locale\ResolverInterface;
use Magento\Framework\NumberFormatter;
use Magento\Framework\NumberFormatterFactory;

/** Numbers, lists and names of languages as the reader of the admin writes them */
class Figures
{
    private const ORDINALS = '%spellout-ordinal';

    /**
     * @param NumberFormatterFactory $formatters
     * @param ResolverInterface $reader
     */
    public function __construct(
        private readonly NumberFormatterFactory $formatters,
        private readonly ResolverInterface $reader
    ) {
    }

    /**
     * Write a count in digits
     *
     * @param int $number
     * @return string
     */
    public function count(int $number): string
    {
        return $this->written($this->formatter(\NumberFormatter::DECIMAL), $number);
    }

    /**
     * Write a part of a whole in percent, to a tenth
     *
     * @param int $part
     * @param int $whole
     * @return string
     */
    public function share(int $part, int $whole): string
    {
        $formatter = $this->formatter(\NumberFormatter::PERCENT);
        $formatter->setAttribute(\NumberFormatter::MAX_FRACTION_DIGITS, 1);

        return $this->written($formatter, $whole === 0 ? 0 : $part / $whole);
    }

    /**
     * Write a small number as a word
     *
     * @param int $number
     * @return string
     */
    public function word(int $number): string
    {
        return $this->written($this->formatter(\NumberFormatter::SPELLOUT), $number);
    }

    /**
     * Write a small number as the word a sentence begins with
     *
     * @param int $number
     * @return string
     */
    public function firstWord(int $number): string
    {
        $word = $this->word($number);

        return mb_strtoupper(mb_substr($word, 0, 1)) . mb_substr($word, 1);
    }

    /**
     * Write a place in a row as a word
     *
     * @param int $number
     * @return string|null Null in a language whose word for it depends on what is counted
     */
    public function place(int $number): ?string
    {
        $formatter = $this->formatter(\NumberFormatter::SPELLOUT);

        return $formatter->setTextAttribute(\NumberFormatter::DEFAULT_RULESET, self::ORDINALS)
            ? $this->written($formatter, $number)
            : null;
    }

    /**
     * Write several things in a row
     *
     * @param list<string> $things
     * @return string
     */
    public function series(array $things): string
    {
        $last = array_pop($things);

        return $things === [] ? (string)$last : (string)__('%1 and %2', implode(', ', $things), $last);
    }

    /**
     * Name the language of a locale
     *
     * @param string $locale Such as `en_US`
     * @return string
     */
    public function language(string $locale): string
    {
        $name = \Locale::getDisplayLanguage($locale, $this->reader->getLocale());

        return $name === false ? $locale : $name;
    }

    /**
     * Get a formatter for the reader's locale
     *
     * @param int $style
     * @return NumberFormatter
     */
    private function formatter(int $style): NumberFormatter
    {
        return $this->formatters->create(['locale' => $this->reader->getLocale(), 'style' => $style]);
    }

    /**
     * Write a number, in plain digits when the formatter cannot
     *
     * @param NumberFormatter $formatter
     * @param int|float $number
     * @return string
     */
    private function written(NumberFormatter $formatter, int|float $number): string
    {
        $written = $formatter->format($number);

        return $written === false ? (string)$number : $written;
    }
}
