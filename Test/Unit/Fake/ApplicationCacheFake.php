<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Magento\Framework\App\CacheInterface;

/**
 * The application cache in memory, on a clock the test moves
 *
 * It behaves as the shop's cache does where a test can tell: an entry saved with a lifetime is read for that many
 * seconds and not after, and an id or a tag of a character the cache does not take is refused with an exception, as
 * the shop's cache refuses it, rather than stored. A miss answers an empty text, as the interface's declared type
 * allows, where the shop's cache answers false.
 */
class ApplicationCacheFake implements CacheInterface
{
    private const VALID_ID = '/^[a-zA-Z0-9_{}]+$/D';

    /**
     * @var array<string, array{data: string, tags: list<string>, until: int|null}>
     */
    private array $entries = [];

    /**
     * @var int
     */
    private int $now = 0;

    public bool $acceptWrites = true;

    private ?bool $disappearsOnFailedRemoval = null;

    public function failNextRemoval(bool $entryDisappears): void
    {
        $this->disappearsOnFailedRemoval = $entryDisappears;
    }

    /**
     * Let some seconds pass
     *
     * @param int $seconds
     * @return void
     */
    public function passes(int $seconds): void
    {
        $this->now += $seconds;
    }

    /**
     * The text of every entry still held, by id
     *
     * @return array<string, string>
     */
    public function entries(): array
    {
        $held = [];
        foreach (array_keys($this->entries) as $identifier) {
            $data = $this->load($identifier);
            if ($data !== '') {
                $held[$identifier] = $data;
            }
        }

        return $held;
    }

    /**
     * Change the text of an entry, keeping its tags and its lifetime
     *
     * @param string $identifier
     * @param string $data
     * @return void
     */
    public function overwrite(string $identifier, string $data): void
    {
        $this->entries[$identifier]['data'] = $data;
    }

    public function getFrontend()
    {
        throw new \LogicException('The in-memory cache has no frontend.');
    }

    public function load($identifier)
    {
        $this->validate($identifier);
        $entry = $this->entries[$identifier] ?? null;
        if ($entry === null || ($entry['until'] !== null && $this->now > $entry['until'])) {
            return '';
        }

        return $entry['data'];
    }

    /**
     * @param string $data
     * @param string $identifier
     * @param array<array-key, mixed> $tags
     * @param int|null $lifeTime
     * @return bool
     */
    public function save($data, $identifier, $tags = [], $lifeTime = null)
    {
        $this->validate($identifier);
        if (!$this->acceptWrites) {
            return false;
        }
        $this->entries[$identifier] = [
            'data' => (string) $data,
            'tags' => $this->validatedTags($tags),
            'until' => $lifeTime === null ? null : $this->now + (int) $lifeTime,
        ];

        return true;
    }

    public function remove($identifier)
    {
        $this->validate($identifier);
        if ($this->disappearsOnFailedRemoval !== null) {
            if ($this->disappearsOnFailedRemoval) {
                unset($this->entries[$identifier]);
            }
            $this->disappearsOnFailedRemoval = null;

            return false;
        }
        unset($this->entries[$identifier]);

        return true;
    }

    /**
     * @param array<array-key, mixed> $tags
     * @return bool
     */
    public function clean($tags = [])
    {
        $named = $this->validatedTags($tags);
        foreach ($this->entries as $identifier => $entry) {
            if ($named === [] || array_intersect($entry['tags'], $named) !== []) {
                unset($this->entries[$identifier]);
            }
        }

        return true;
    }

    /**
     * @param array<array-key, mixed> $tags
     * @return list<string>
     */
    private function validatedTags(array $tags): array
    {
        $named = [];
        foreach ($tags as $tag) {
            $named[] = $this->validate($tag);
        }

        return $named;
    }

    /**
     * Refuse an id or a tag the shop's cache refuses
     *
     * @param mixed $name
     * @return string The name, once it is one the cache takes
     */
    private function validate(mixed $name): string
    {
        if (!is_string($name) || preg_match(self::VALID_ID, $name) !== 1) {
            throw new \InvalidArgumentException(sprintf(
                'Invalid id or tag "%s": must use only [a-zA-Z0-9_{}].',
                is_scalar($name) ? (string) $name : get_debug_type($name)
            ));
        }

        return $name;
    }
}
