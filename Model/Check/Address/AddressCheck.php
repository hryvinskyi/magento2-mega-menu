<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address;

/**
 * The last check of an address outside the shop: when it ran and what came of it
 */
class AddressCheck
{
    /**
     * @param string $url
     * @param string $checkedAt UTC, `Y-m-d H:i:s`
     * @param AddressOutcome $outcome
     * @param int|null $statusCode Null when no answer decided the outcome
     */
    public function __construct(
        private readonly string $url,
        private readonly string $checkedAt,
        private readonly AddressOutcome $outcome,
        private readonly ?int $statusCode = null
    ) {
    }

    /**
     * Get the address, as the menus hold it
     *
     * @return string
     */
    public function getUrl(): string
    {
        return $this->url;
    }

    /**
     * Get the instant of the check
     *
     * @return string UTC, `Y-m-d H:i:s`
     */
    public function getCheckedAt(): string
    {
        return $this->checkedAt;
    }

    /**
     * Get what came of the check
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
