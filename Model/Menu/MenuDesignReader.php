<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Menu;

use Hryvinskyi\MegaMenuApi\Api\Data\MenuDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenuApi\Api\Menu\MenuDesignReaderInterface;

/**
 * Reads a menu's Design from its stored form, strictly
 *
 * A choice the stored form does not hold takes its default; a key the Design does not have, a value of the wrong
 * type and a choice the Design does not offer are refused with their place. The breakpoint of the bar is kept per
 * breakpoint set, as breakpoint set → breakpoint name, both written in lower-case letters and digits. The accent is
 * six hex digits after `#`, in either case, and kept in lower case, or '' for the theme's own.
 */
class MenuDesignReader implements MenuDesignReaderInterface
{
    /**
     * The choices that take one of a few texts, with the texts they take; the first is the default
     */
    private const CHOICES = [
        MenuDesign::ALIGN => ['center', 'left'],
        MenuDesign::TRIGGER => [MenuDesignInterface::TRIGGER_HOVER, MenuDesignInterface::TRIGGER_CLICK],
        MenuDesign::ANIMATION => ['fade', 'shift', 'none'],
        MenuDesign::MOBILE => ['drill', 'accordion'],
        MenuDesign::PICTURES => ['', MenuDesignInterface::PICTURES_OPEN, MenuDesignInterface::PICTURES_PAGE],
        MenuDesign::SUBMENUS => ['', MenuDesignInterface::SUBMENUS_PAGE, MenuDesignInterface::SUBMENUS_NEEDED],
    ];

    /**
     * Whether the titles of the bar are in capitals when the stored form does not say
     */
    private const UPPERCASE_BY_DEFAULT = true;

    /**
     * Whether a bar of the menu's own items stays at the bottom of a narrow screen when the stored form does not say
     */
    private const BOTTOM_BAR_BY_DEFAULT = false;

    /**
     * An accent: `#` and six hex digits, and nothing after them, a newline included
     */
    private const ACCENT = '/^#[0-9a-f]{6}$/Di';

    /**
     * A breakpoint set or a breakpoint: lower-case letters and digits, with at least one letter and nothing after
     * them, a newline included
     */
    private const NAME = '/^(?=[a-z0-9]*[a-z])[a-z0-9]+$/D';

    /**
     * @param MenuFactoryInterface $factory
     */
    public function __construct(private readonly MenuFactoryInterface $factory)
    {
    }

    /**
     * @inheritDoc
     */
    public function defaults(): MenuDesignInterface
    {
        return $this->read([]);
    }

    /**
     * Read a Design from the text it is stored as
     *
     * @param string|null $json null or '' for a menu whose Design was never changed
     * @return MenuDesignInterface
     * @throws InvalidDesignException
     */
    public function readJson(?string $json): MenuDesignInterface
    {
        if ($json === null || $json === '') {
            return $this->defaults();
        }
        try {
            $stored = json_decode($json, true, 8, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            throw new InvalidDesignException(__('The Design is not readable.'), '', $exception);
        }
        if (!is_array($stored)) {
            throw new InvalidDesignException(__('The Design is not an object.'), '');
        }

        return $this->read($stored);
    }

    /**
     * @inheritDoc
     */
    public function read(array $stored, string $path = ''): MenuDesignInterface
    {
        $others = [MenuDesign::UPPERCASE, MenuDesign::BAR_FROM, MenuDesign::ACCENT, MenuDesign::BOTTOM_BAR];
        foreach (array_keys($stored) as $key) {
            if (!isset(self::CHOICES[$key]) && !in_array($key, $others, true)) {
                throw new InvalidDesignException(
                    __('A menu\'s Design has no "%1".', (string)$key),
                    $this->path($path, (string)$key)
                );
            }
        }

        return $this->factory->design(
            $this->choice($stored, MenuDesign::ALIGN, $path),
            $this->uppercase($stored, $path),
            $this->barFrom($stored, $path),
            $this->choice($stored, MenuDesign::TRIGGER, $path),
            $this->choice($stored, MenuDesign::ANIMATION, $path),
            $this->choice($stored, MenuDesign::MOBILE, $path),
            $this->choice($stored, MenuDesign::PICTURES, $path),
            $this->choice($stored, MenuDesign::SUBMENUS, $path),
            $this->accent($stored, $path),
            $this->bottomBar($stored, $path)
        );
    }

    /**
     * One of the texts a choice takes
     *
     * @param array<array-key,mixed> $stored
     * @param string $key
     * @param string $path
     * @return string
     * @throws InvalidDesignException
     */
    private function choice(array $stored, string $key, string $path): string
    {
        $offered = self::CHOICES[$key];
        if (!array_key_exists($key, $stored)) {
            return $offered[0];
        }
        $value = $stored[$key];
        if (!is_string($value) || !in_array($value, $offered, true)) {
            throw new InvalidDesignException(
                __('The Design\'s "%1" is one of: %2.', $key, implode(', ', $offered)),
                $this->path($path, $key)
            );
        }

        return $value;
    }

    /**
     * Whether the titles of the bar are in capitals
     *
     * @param array<array-key,mixed> $stored
     * @param string $path
     * @return bool
     * @throws InvalidDesignException
     */
    private function uppercase(array $stored, string $path): bool
    {
        $value = $stored[MenuDesign::UPPERCASE] ?? self::UPPERCASE_BY_DEFAULT;
        if (!is_bool($value)) {
            throw new InvalidDesignException(
                __('The Design\'s "%1" is true or false.', MenuDesign::UPPERCASE),
                $this->path($path, MenuDesign::UPPERCASE)
            );
        }

        return $value;
    }

    /**
     * The colour of the menu's active and hovered titles
     *
     * @param array<array-key,mixed> $stored
     * @param string $path
     * @return string `#rrggbb` in lower case, or '' for the theme's own
     * @throws InvalidDesignException
     */
    private function accent(array $stored, string $path): string
    {
        $value = $stored[MenuDesign::ACCENT] ?? '';
        if (!is_string($value) || ($value !== '' && preg_match(self::ACCENT, $value) !== 1)) {
            throw new InvalidDesignException(
                __('The Design\'s "%1" is a colour written # and six hex digits, or empty.', MenuDesign::ACCENT),
                $this->path($path, MenuDesign::ACCENT)
            );
        }

        return strtolower($value);
    }

    /**
     * Whether a bar of the menu's own items stays at the bottom of a narrow screen
     *
     * @param array<array-key,mixed> $stored
     * @param string $path
     * @return bool
     * @throws InvalidDesignException
     */
    private function bottomBar(array $stored, string $path): bool
    {
        $value = $stored[MenuDesign::BOTTOM_BAR] ?? self::BOTTOM_BAR_BY_DEFAULT;
        if (!is_bool($value)) {
            throw new InvalidDesignException(
                __('The Design\'s "%1" is true or false.', MenuDesign::BOTTOM_BAR),
                $this->path($path, MenuDesign::BOTTOM_BAR)
            );
        }

        return $value;
    }

    /**
     * The breakpoint from which the menu is a bar, per breakpoint set
     *
     * @param array<array-key,mixed> $stored
     * @param string $path
     * @return array<string, string>
     * @throws InvalidDesignException
     */
    private function barFrom(array $stored, string $path): array
    {
        $value = $stored[MenuDesign::BAR_FROM] ?? [];
        $here = $this->path($path, MenuDesign::BAR_FROM);
        if (!is_array($value)) {
            throw new InvalidDesignException(
                __('The Design\'s "%1" names a breakpoint for each breakpoint set.', MenuDesign::BAR_FROM),
                $here
            );
        }
        $barFrom = [];
        foreach ($value as $set => $breakpoint) {
            $set = (string)$set;
            if (!$this->isName($set) || !is_string($breakpoint) || !$this->isName($breakpoint)) {
                throw new InvalidDesignException(
                    __('A breakpoint set and its breakpoint are lower-case letters and digits.'),
                    $this->path($here, $set)
                );
            }
            $barFrom[$set] = $breakpoint;
        }

        return $barFrom;
    }

    /**
     * Whether a text is the name of a breakpoint set or of a breakpoint
     *
     * @param string $name
     * @return bool
     */
    private function isName(string $name): bool
    {
        return preg_match(self::NAME, $name) === 1;
    }

    /**
     * The place of a key inside the place given
     *
     * @param string $path
     * @param string $key
     * @return string
     */
    private function path(string $path, string $key): string
    {
        return $path === '' ? $key : $path . '.' . $key;
    }
}
