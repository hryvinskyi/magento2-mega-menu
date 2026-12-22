<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Factory;

use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressAnswerFactory;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheck;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressCheckFactory;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressOutcome;
use Hryvinskyi\MegaMenu\Model\Check\Address\AddressValueFactoryInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTarget;
use Hryvinskyi\MegaMenu\Model\Check\Address\CheckedTargetFactory;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopAnswer;
use Hryvinskyi\MegaMenu\Model\Check\Address\HopAnswerFactory;

/**
 * Delegates to the generated factories of the address check's values
 */
class AddressValueFactoryAdapter implements AddressValueFactoryInterface
{
    /**
     * @param CheckedTargetFactory $targets
     * @param HopAnswerFactory $hopAnswers
     * @param AddressAnswerFactory $answers
     * @param AddressCheckFactory $checks
     */
    public function __construct(
        private readonly CheckedTargetFactory $targets,
        private readonly HopAnswerFactory $hopAnswers,
        private readonly AddressAnswerFactory $answers,
        private readonly AddressCheckFactory $checks
    ) {
    }

    /**
     * @inheritDoc
     */
    public function target(string $url, string $host, int $port, string $address): CheckedTarget
    {
        return $this->targets->create(['url' => $url, 'host' => $host, 'port' => $port, 'address' => $address]);
    }

    /**
     * @inheritDoc
     */
    public function hopAnswer(int $status, string $location): HopAnswer
    {
        return $this->hopAnswers->create(['status' => $status, 'location' => $location]);
    }

    /**
     * @inheritDoc
     */
    public function answer(AddressOutcome $outcome, ?int $statusCode): AddressAnswer
    {
        return $this->answers->create(['outcome' => $outcome, 'statusCode' => $statusCode]);
    }

    /**
     * @inheritDoc
     */
    public function check(string $url, string $checkedAt, AddressOutcome $outcome, ?int $statusCode): AddressCheck
    {
        return $this->checks->create([
            'url' => $url,
            'checkedAt' => $checkedAt,
            'outcome' => $outcome,
            'statusCode' => $statusCode,
        ]);
    }
}
