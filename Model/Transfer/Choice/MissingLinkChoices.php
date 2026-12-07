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
 * Filled through the container configuration (argument `choices`); every choice `MissingLinkChoice` names has one.
 */
class MissingLinkChoices
{
    /**
     * @var array<string, MissingLinkChoiceInterface>
     */
    private array $choices = [];

    /**
     * @param array<array-key,MissingLinkChoiceInterface> $choices each found by its own code
     */
    public function __construct(array $choices = [])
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
}
