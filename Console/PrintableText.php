<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Console;

use Symfony\Component\Console\Formatter\OutputFormatter;

/**
 * A text of the shop's own data as a terminal may print it: without control characters, its style tags escaped
 *
 * A name, a label or an address arrives from an export file or from a person with only its ends trimmed, so it can
 * hold the sequences a terminal acts on and the tags the console's formatter reads. Everything a command prints of
 * such text goes through here, so a file can neither send sequences to the terminal nor restyle the output.
 */
class PrintableText
{
    /**
     * Characters a terminal acts on rather than shows: the C0 and C1 ranges and delete
     */
    private const CONTROL_CHARACTERS = '/[\x00-\x1F\x7F\x{80}-\x{9F}]/u';

    /**
     * Get a text as a terminal may print it
     *
     * @param string $text
     * @return string '' for a text that is no text in this shop's encoding
     */
    public function of(string $text): string
    {
        return OutputFormatter::escape((string)preg_replace(self::CONTROL_CHARACTERS, '', $text));
    }
}
