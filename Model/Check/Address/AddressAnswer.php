<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * What came of requesting an address, and the status of the answer that decided it
 */
class AddressAnswer
{
    /**
     * @param AddressOutcome $outcome
     * @param int|null $statusCode Null when no answer decided the outcome
     */
    public function __construct(private readonly AddressOutcome $outcome, private readonly ?int $statusCode = null)
    {
    }

    /**
     * Get what came of the request
     *
     * @return AddressOutcome
     */
    public function getOutcome(): AddressOutcome
    {
        return $this->outcome;
    }

    /**
     * Get the HTTP status of the answer that decided the outcome
     *
     * @return int|null Null when the address was refused or did not answer
     */
    public function getStatusCode(): ?int
    {
        return $this->statusCode;
    }
}
