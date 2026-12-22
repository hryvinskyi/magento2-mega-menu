<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\PathLookupInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Magento\Framework\App\ActionInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\Route\ConfigInterface;
use Magento\Framework\App\Router\ActionList;

/**
 * Paths the storefront's standard routes lead to an action: `customer/account/login`, or `contact` for the first
 * action of its route
 */
class RoutedPaths implements PathLookupInterface
{
    private const FIRST = 'index';

    /**
     * @param ConfigInterface $routes
     * @param ActionList $actions
     */
    public function __construct(
        private readonly ConfigInterface $routes,
        private readonly ActionList $actions
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getVerdict(): PathVerdict
    {
        return PathVerdict::Answers;
    }

    /**
     * @inheritDoc
     */
    public function among(int $storeId, array $paths): array
    {
        return array_values(array_filter($paths, $this->isRouted(...)));
    }

    /**
     * Whether a route has an action at a path
     *
     * @param string $path
     * @return bool
     */
    private function isRouted(string $path): bool
    {
        [$front, $controller, $action] = [...explode('/', $path), self::FIRST, self::FIRST];
        foreach ($this->routes->getModulesByFrontName($front, Area::AREA_FRONTEND) as $module) {
            $class = $this->actions->get($module, '', $controller, $action);
            if (is_string($class) && is_subclass_of($class, ActionInterface::class)) {
                return true;
            }
        }

        return false;
    }
}
