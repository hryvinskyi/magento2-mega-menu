<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Fixture;

use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Event\ManagerInterface;

/**
 * The application's event manager, keeping a note of the tags each cache cleaning it dispatches names and of the
 * data of every event, and telling a test's own listener at the moment an event is dispatched
 */
class RecordingEventManager implements ManagerInterface
{
    /**
     * @var list<list<string>>
     */
    private array $cleanings = [];

    /**
     * @var array<string, list<array<array-key, mixed>>>
     */
    private array $dispatched = [];

    /**
     * @var array<string, list<\Closure(array<array-key, mixed>): void>>
     */
    private array $listeners = [];

    public function __construct(private readonly ManagerInterface $inner)
    {
    }

    /**
     * @param string $eventName
     * @param array<array-key, mixed> $data
     * @return void
     */
    public function dispatch($eventName, array $data = [])
    {
        $object = $data['object'] ?? null;
        if ($eventName === 'clean_cache_by_tags' && $object instanceof IdentityInterface) {
            $this->cleanings[] = array_values(array_map('strval', $object->getIdentities()));
        }
        $this->dispatched[$eventName][] = $data;
        foreach ($this->listeners[$eventName] ?? [] as $listener) {
            $listener($data);
        }
        $this->inner->dispatch($eventName, $data);
    }

    /**
     * Call a listener with the data of each dispatch of an event, when it is dispatched
     *
     * @param string $eventName
     * @param \Closure(array<array-key, mixed>): void $listener
     * @return void
     */
    public function listen(string $eventName, \Closure $listener): void
    {
        $this->listeners[$eventName][] = $listener;
    }

    /**
     * Get the data of each dispatch of an event, in the order they were dispatched
     *
     * @param string $eventName
     * @return list<array<array-key, mixed>>
     */
    public function dataOf(string $eventName): array
    {
        return $this->dispatched[$eventName] ?? [];
    }

    /**
     * Get the tags of each `clean_cache_by_tags` event, in the order they were dispatched
     *
     * @return list<list<string>>
     */
    public function cleanings(): array
    {
        return $this->cleanings;
    }
}
