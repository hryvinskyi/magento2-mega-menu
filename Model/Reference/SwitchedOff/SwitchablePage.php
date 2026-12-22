<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Reference\SwitchedOff;

use Hryvinskyi\MegaMenu\Model\Reference\Kind\PageLinkKind;
use Hryvinskyi\MegaMenu\Model\Storage\RowValues;
use Magento\Framework\Model\AbstractModel;

/**
 * A CMS page, which is on or off as a whole, in the store views it is assigned to
 */
class SwitchablePage implements SwitchableThingInterface
{
    private const IDENTIFIER = 'identifier';

    /**
     * Where the shop's admin sends the store views of a page, and where a page that was read holds them
     */
    private const STORES = ['stores', 'store_id'];

    /**
     * @param RowValues $values
     */
    public function __construct(private readonly RowValues $values)
    {
    }

    /**
     * @inheritDoc
     */
    public function getKind(): string
    {
        return PageLinkKind::CODE;
    }

    /**
     * @inheritDoc
     */
    public function referenceOf(AbstractModel $saved): string
    {
        return $this->values->text([self::IDENTIFIER => $saved->getData(self::IDENTIFIER)], self::IDENTIFIER);
    }

    /**
     * @inheritDoc
     */
    public function storeIdsOf(AbstractModel $saved): array
    {
        foreach (self::STORES as $field) {
            if ($saved->hasData($field)) {
                return $this->values->ints((array)$saved->getData($field));
            }
        }

        return [];
    }
}
