<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Fixture;

use Magento\TestFramework\Helper\Bootstrap;

/**
 * The test application's objects, typed
 */
class Objects
{
    /**
     * The shared instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @return T
     */
    public static function get(string $type): object
    {
        return self::typed(Bootstrap::getObjectManager()->get($type), $type);
    }

    /**
     * A new instance of a type
     *
     * @template T of object
     * @param class-string<T> $type
     * @param array<string, mixed> $arguments
     * @return T
     */
    public static function create(string $type, array $arguments = []): object
    {
        return self::typed(Bootstrap::getObjectManager()->create($type, $arguments), $type);
    }

    /**
     * @template T of object
     * @param mixed $object
     * @param class-string<T> $type
     * @return T
     */
    private static function typed(mixed $object, string $type): object
    {
        if (!$object instanceof $type) {
            throw new \LogicException(sprintf('The test application made no %s.', $type));
        }

        return $object;
    }
}
