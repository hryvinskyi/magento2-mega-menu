<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenDesignInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenPictureInterface;

/**
 * The own design of an entry, a column or a block of a written menu, immutable
 *
 * A new instance holds nothing; its values arrive through withData(), which answers a filled copy: the values are
 * keyed by names a part's design gives them, which a generated factory would read as wiring.
 */
class WrittenDesign implements WrittenDesignInterface
{
    /**
     * @var array<string, int|bool|string|array<string, int|bool|string>>
     */
    private array $values = [];

    /**
     * @var string
     */
    private string $icon = '';

    /**
     * @var WrittenPictureInterface|null
     */
    private ?WrittenPictureInterface $picture = null;

    /**
     * @var string
     */
    private string $iconPlace = self::ICON_BEFORE;

    /**
     * @var string
     */
    private string $iconSet = '';

    /**
     * A copy holding these values
     *
     * @param array<string,int|bool|string|array<string,int|bool|string>> $values
     * @param string $icon
     * @param WrittenPictureInterface|null $picture
     * @param string $iconPlace
     * @param string $iconSet
     * @return self
     */
    public function withData(
        array $values,
        string $icon,
        ?WrittenPictureInterface $picture,
        string $iconPlace,
        string $iconSet = ''
    ): self {
        $copy = clone $this;
        $copy->values = $values;
        $copy->icon = $icon;
        $copy->picture = $picture;
        $copy->iconPlace = $iconPlace;
        $copy->iconSet = $iconSet;

        return $copy;
    }

    /**
     * @inheritDoc
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @inheritDoc
     */
    public function getIcon(): string
    {
        return $this->icon;
    }

    /**
     * @inheritDoc
     */
    public function getIconSet(): string
    {
        return $this->iconSet;
    }

    /**
     * @inheritDoc
     */
    public function getPicture(): ?WrittenPictureInterface
    {
        return $this->picture;
    }

    /**
     * @inheritDoc
     */
    public function getIconPlace(): string
    {
        return $this->iconPlace;
    }
}
