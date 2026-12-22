<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Transfer\Choice;

use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;

/**
 * The choices for a missing link, by code
 *
 * Filled through the container configuration (argument `choices`); every choice `MissingLinkChoice` names has one. The
 * configuration also names the kinds of link a person is first offered to keep as an address (argument `kept`): those
 * whose thing is likely to come to this shop later under the same address. Any other kind is first offered to be left
 * out.
 */
class MissingLinkChoices
{
    /**
     * @var array<string, MissingLinkChoiceInterface>
     */
    private array $choices = [];

    /**
     * @param array<array-key,MissingLinkChoiceInterface> $choices each found by its own code
     * @param array<string,bool> $kept The code of a kind of link => whether keeping its address is suggested
     */
    public function __construct(array $choices = [], private readonly array $kept = [])
    {
        foreach ($choices as $choice) {
            $this->choices[$choice->getCode()] = $choice;
        }
    }

    /**
     * Get what a choice does
     *
     * @param MissingLinkChoice $choice
     * @return MissingLinkChoiceInterface
     * @throws \InvalidArgumentException When no class does what the choice names
     */
    public function get(MissingLinkChoice $choice): MissingLinkChoiceInterface
    {
        return $this->choices[$choice->value]
            ?? throw new \InvalidArgumentException(sprintf('No choice is registered as "%s".', $choice->value));
    }

    /**
     * Get the choice a person is first offered for a missing link
     *
     * @param string $kind
     * @param string $address The address it can be kept as; '' when it cannot be kept
     * @return MissingLinkChoice
     */
    public function suggested(string $kind, string $address): MissingLinkChoice
    {
        return $address !== '' && ($this->kept[$kind] ?? false)
            ? MissingLinkChoice::KeepAddress
            : MissingLinkChoice::LeaveOut;
    }
}
