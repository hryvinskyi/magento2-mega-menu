<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Choice;

/**
 * What an import does with a link to a thing this shop does not have, as the person chose it
 *
 * The choice only says what stands in the link's place. Where nothing stands in it, the link is left out: the part
 * that holds it goes, or, for a block that works without it, the link becomes "no link".
 */
interface MissingLinkChoiceInterface
{
    /**
     * Get the choice's code, as `MissingLinkChoice` names it
     *
     * @return string
     */
    public function getCode(): string;

    /**
     * Get the reference that stands in place of the missing link
     *
     * @param string $address The address the missing link offers to keep: a path of this shop, or '' for none
     * @return array<string, string>|null Null when nothing stands in its place
     */
    public function replacement(string $address): ?array;
}
