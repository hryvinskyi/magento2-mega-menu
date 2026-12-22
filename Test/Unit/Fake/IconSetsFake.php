<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\Data\IconSearchResultInterface;
use Hryvinskyi\Icons\Api\Exception\UnknownIconSetException;
use Hryvinskyi\Icons\Api\IconCatalogueInterface;
use Hryvinskyi\Icons\Api\IconSetInterface;
use Hryvinskyi\Icons\Api\IconSetPoolInterface;

/**
 * Icon sets held in memory: the ones the shop draws from, and which of them a person is offered
 *
 * A search finds the names that hold every word, in the order the test gives them.
 */
class IconSetsFake implements IconCatalogueInterface, IconSetPoolInterface
{
    /**
     * @param array<string, string> $offered Set code → the name a person reads
     * @param array<string, list<string>> $held Set code → the names of its icons; a set may be held and not offered
     */
    public function __construct(private readonly array $offered, private readonly array $held)
    {
    }

    /**
     * @inheritDoc
     */
    public function sets(): array
    {
        return $this->offered;
    }

    /**
     * @inheritDoc
     */
    public function search(string $set, string $words, int $offset, int $limit): IconSearchResultInterface
    {
        if (!isset($this->offered[$set])) {
            throw new UnknownIconSetException(sprintf('No set "%s" is offered.', $set));
        }
        $found = array_values(array_filter(
            $this->held[$set] ?? [],
            static function (string $name) use ($words): bool {
                foreach (preg_split('/\s+/', $words, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
                    if (!str_contains($name, $word)) {
                        return false;
                    }
                }

                return true;
            }
        ));

        return new IconSearchResultFake(array_slice($found, $offset, $limit), count($found));
    }

    /**
     * @inheritDoc
     */
    public function get(string $code): IconSetInterface
    {
        return new IconSetFake(
            $code,
            $this->held[$code] ?? throw new UnknownIconSetException(sprintf('No set "%s".', $code))
        );
    }
}
