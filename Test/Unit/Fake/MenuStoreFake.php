<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Menu\MenuCreationInterface;
use Hryvinskyi\MegaMenu\Model\Menu\TakenCodesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\TreeInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The menu table held in memory: the menus a test puts in, and every menu inserted, read back by id or identifier
 */
class MenuStoreFake implements MenuCreationInterface, MenuRepositoryInterface, TakenCodesInterface
{
    /**
     * The menus inserted, in the order they were inserted
     *
     * @var list<array{id: int, code: string, name: string, place: string, storeIds: list<int>,
     *     design: MenuDesignInterface, draft: TreeInterface, actor: string}>
     */
    public array $inserted = [];

    /**
     * @var array<int, MenuInterface>
     */
    private array $menus = [];

    /**
     * @var int
     */
    private int $nextId = 100;

    /**
     * @param list<MenuInterface> $menus menus the table holds before the test
     */
    public function __construct(array $menus = [])
    {
        foreach ($menus as $menu) {
            $this->menus[$menu->getId()] = $menu;
        }
    }

    public function insert(
        string $code,
        string $name,
        string $place,
        array $storeIds,
        MenuDesignInterface $design,
        TreeInterface $draft,
        string $actor
    ): int {
        $id = $this->nextId++;
        $this->inserted[] = [
            'id' => $id,
            'code' => $code,
            'name' => $name,
            'place' => $place,
            'storeIds' => $storeIds,
            'design' => $design,
            'draft' => $draft,
            'actor' => $actor,
        ];
        $this->menus[$id] = (new MenuFactoryFake())
            ->menu($id, $code, $name, $place, $storeIds, $design, '2026-12-04 10:00:00', $actor);

        return $id;
    }

    public function isTaken(string $code): bool
    {
        foreach ($this->menus as $menu) {
            if ($menu->getCode() === $code) {
                return true;
            }
        }

        return false;
    }

    public function get(int $menuId): MenuInterface
    {
        return $this->menus[$menuId] ?? throw new NoSuchEntityException(__('No menu has the id %1.', $menuId));
    }

    public function getByCode(string $code): MenuInterface
    {
        foreach ($this->menus as $menu) {
            if ($menu->getCode() === $code) {
                return $menu;
            }
        }
        throw new NoSuchEntityException(__('No menu has the identifier "%1".', $code));
    }

    public function getList(): array
    {
        return array_values($this->menus);
    }
}
