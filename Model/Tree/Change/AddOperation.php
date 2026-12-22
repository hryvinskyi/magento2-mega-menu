<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Tree\Change;

use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ChangeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;

/**
 * Adds a part, with the parts inside it, under a holder: `in` names the holder, `''` the top level of the menu; `to`
 * is its position among the holder's children, from 0, a position past the end making it the last; `part` is the
 * part in its stored form without its identifier, which is the change's
 *
 * The change is passed over when its holder is no longer in the tree, or when the tree has a part with its
 * identifier already. The part is read where it is added as a stored menu is read, so a part that cannot stand there
 * is refused, and with it the change.
 */
class AddOperation implements ChangeOperationInterface
{
    private const CODE = 'add';
    private const HOLDER = 'in';
    private const POSITION = 'to';
    private const PART = 'part';
    private const ID = 'id';
    private const ID_LENGTH = 40;

    /**
     * @param FieldChecker $fields
     * @param StoredPlacing $placing
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly StoredPlacing $placing
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return self::CODE;
    }

    /**
     * @inheritDoc
     */
    public function checkArguments(ValuesInterface $arguments, string $path): void
    {
        $this->fields->onlyFields($arguments, [self::HOLDER, self::POSITION, self::PART], $path);
        $this->fields->required($arguments, self::HOLDER, $path);
        $this->fields->text($arguments, self::HOLDER, self::ID_LENGTH, $path);
        $this->fields->required($arguments, self::POSITION, $path);
        $this->fields->number($arguments, self::POSITION, 0, PHP_INT_MAX, $path);
        $this->fields->required($arguments, self::PART, $path);
        $part = $arguments->toArray()[self::PART] ?? null;
        if (!is_array($part) || ($part !== [] && array_is_list($part))) {
            throw new InvalidTreeException(__('A change adds a part written as an object.'), $path . '.' . self::PART);
        }
        if (array_key_exists(self::ID, $part)) {
            throw new InvalidTreeException(
                __('The part a change adds is identified by the change.'),
                $path . '.' . self::PART . '.' . self::ID
            );
        }
    }

    /**
     * @inheritDoc
     */
    public function apply(TreeInterface $tree, ChangeInterface $change): TreeInterface
    {
        $arguments = $change->getValues();
        $holderId = $arguments->text(self::HOLDER);
        $part = $arguments->toArray()[self::PART] ?? null;
        if ($tree->find($change->getPartId()) !== null
            || ($holderId !== '' && $tree->find($holderId) === null)
            || !is_array($part)
        ) {
            return $tree;
        }

        return $this->placing->insert(
            $tree,
            $holderId,
            $arguments->number(self::POSITION),
            [self::ID => $change->getPartId()] + $part
        );
    }
}
