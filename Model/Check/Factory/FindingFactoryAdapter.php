<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Factory;

use Hryvinskyi\MegaMenu\Model\Check\FindingFactory;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;

/**
 * Delegates to the generated factory of findings
 *
 * The finding is created empty and filled afterwards: the compiled container drops a null passed to the generated
 * factory.
 */
class FindingFactoryAdapter implements FindingFactoryInterface
{
    /**
     * @param FindingFactory $findings
     */
    public function __construct(private readonly FindingFactory $findings)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        string $code,
        FindingTone $tone,
        ?string $partId = null,
        ?int $storeId = null,
        array $facts = []
    ): FindingInterface {
        return $this->findings->create()->withFinding($code, $tone, $partId, $storeId, $facts);
    }
}
