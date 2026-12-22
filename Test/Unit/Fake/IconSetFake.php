<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\Icons\Api\Exception\UnknownGlyphException;
use Hryvinskyi\Icons\Api\IconSetInterface;

/**
 * An icon set of a few names, each drawn as one line as long as its name, with strokes in a box of 24
 */
class IconSetFake implements IconSetInterface
{
    /**
     * @param string $code
     * @param list<string> $names
     */
    public function __construct(private readonly string $code, private readonly array $names)
    {
    }

    /**
     * @inheritDoc
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * @inheritDoc
     */
    public function getViewBox(): string
    {
        return '0 0 24 24';
    }

    /**
     * @inheritDoc
     */
    public function getAttributes(): array
    {
        return ['fill' => 'none', 'stroke' => 'currentColor'];
    }

    /**
     * @inheritDoc
     */
    public function hasGlyph(string $name): bool
    {
        return in_array($name, $this->names, true);
    }

    /**
     * @inheritDoc
     */
    public function getPaths(string $name): array
    {
        if (!$this->hasGlyph($name)) {
            throw new UnknownGlyphException(sprintf('No glyph "%s" in "%s".', $name, $this->code));
        }

        return ['M0 0h' . strlen($name)];
    }
}
