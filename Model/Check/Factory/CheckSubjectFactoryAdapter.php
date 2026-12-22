<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Factory;

use Hryvinskyi\MegaMenu\Model\Check\CheckSubjectFactory;
use Hryvinskyi\MegaMenuApi\Api\Check\CheckSubjectFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Version\DraftContentInterface;

/**
 * Delegates to the generated factory of check subjects; the subject is created empty and filled afterwards
 */
class CheckSubjectFactoryAdapter implements CheckSubjectFactoryInterface
{
    /**
     * @param CheckSubjectFactory $subjects
     */
    public function __construct(private readonly CheckSubjectFactory $subjects)
    {
    }

    /**
     * @inheritDoc
     */
    public function create(
        int $menuId,
        DraftContentInterface $content,
        array $storeIds,
        string $draftToken
    ): CheckSubjectInterface {
        return $this->subjects->create()->withSubject($menuId, $content, $storeIds, $draftToken);
    }
}
