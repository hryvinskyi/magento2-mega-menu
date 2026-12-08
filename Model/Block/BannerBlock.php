<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Block;

use Hryvinskyi\MegaMenu\Model\Editing\CommonFields;
use Hryvinskyi\MegaMenu\Model\Picture\PictureWriterInterface;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceResolversInterface;
use Hryvinskyi\MegaMenu\Model\Tree\Check\FieldChecker;
use Hryvinskyi\MegaMenu\Model\Write\Keys;
use Hryvinskyi\MegaMenu\Model\Write\Rule\ShownTitle;
use Hryvinskyi\MegaMenu\Model\Write\Screens;
use Hryvinskyi\MegaMenuApi\Api\BlockKindInterface;
use Hryvinskyi\MegaMenuApi\Api\Config\LeftOutLinksInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldChoiceInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\KindDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WriteContextInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenBlockInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\FieldDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Editing\KindDescriptionFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Written\BlockFactoryInterface;

/**
 * A banner: a picture with a kicker, a heading and a call to action, and a link around it
 *
 * Fields: `img` (`file`, a picture below the media folder's `mega_menu/`; `w` and `h`, the size it is shown at, 1
 * to 2000 each), `alt`, `kicker`, `t` and `cta` (texts typed per store view), `link` (a category, a CMS page, an
 * address or none) and `tone` (`dark`, the default, or `light`).
 *
 * Written with the picture at its shown size and at twice that, carrying the alternative text of the store view;
 * the heading is its title, and `kicker`, `cta` and `tone` are its values. A banner whose link leads to something
 * that is not available keeps its picture and loses the link while the shop leaves such links out; a banner whose
 * picture cannot be made is left out.
 */
class BannerBlock implements BlockKindInterface
{
    private const CODE = 'banner';

    /**
     * The glyph a screen draws the block's rows with
     */
    private const ICON = 'image';
    private const FIELDS = ['img', 'alt', 'kicker', 't', 'cta', 'link', 'tone', 'cond', 'hide'];
    private const PICTURE = 'img';
    private const PICTURE_FIELDS = ['file', 'w', 'h'];
    private const LINK = 'link';
    private const LINKS = ['cat', 'cms', 'url', 'none'];
    private const TONES = ['dark', 'light'];
    private const DEFAULT_TONE = 'dark';
    private const MIN_SIDE = 1;
    private const MAX_SIDE = 2000;
    private const PATH_LENGTH = 255;

    /**
     * A file below `mega_menu/` of the media folder, of a kind a banner shows, with no backslash or control character
     */
    private const FILE_PATTERN = '~^mega_menu/[^\\\\\x00-\x1f]+\.(jpe?g|png|webp|gif)$~iD';

    /**
     * @param FieldChecker $fields
     * @param ReferenceResolversInterface $links
     * @param LeftOutLinksInterface $config
     * @param PictureWriterInterface $pictures
     * @param ShownTitle $titles
     * @param Screens $screens
     * @param Keys $keys
     * @param BlockFactoryInterface $written
     * @param FieldDescriptionFactoryInterface $descriptions
     * @param KindDescriptionFactoryInterface $kinds
     * @param CommonFields $common
     */
    public function __construct(
        private readonly FieldChecker $fields,
        private readonly ReferenceResolversInterface $links,
        private readonly LeftOutLinksInterface $config,
        private readonly PictureWriterInterface $pictures,
        private readonly ShownTitle $titles,
        private readonly Screens $screens,
        private readonly Keys $keys,
        private readonly BlockFactoryInterface $written,
        private readonly FieldDescriptionFactoryInterface $descriptions,
        private readonly KindDescriptionFactoryInterface $kinds,
        private readonly CommonFields $common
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
    public function check(PartInterface $part, string $path): void
    {
        $values = $part->getValues();
        $this->fields->onlyFields($values, self::FIELDS, $path);
        $this->fields->required($values, self::PICTURE, $path);
        $this->checkPicture($values, $path . '.' . self::PICTURE);
        foreach (['alt', 'kicker', 't', 'cta'] as $texts) {
            $this->fields->titles($values, $texts, $path);
        }
        $this->fields->reference($values, self::LINK, self::LINKS, $path);
        $this->fields->oneOf($values, 'tone', self::TONES, $path);
        $this->fields->rule($values, 'cond', $path);
        $this->fields->screens($values, 'hide', $path);
        if ($part->getChildren() !== []) {
            throw new InvalidTreeException(__('A banner holds no parts.'), $path . '.kids');
        }
    }

    /**
     * @inheritDoc
     */
    public function describe(): ?KindDescriptionInterface
    {
        $banner = (string)__('Banner');
        $inRecord = '';

        return $this->kinds->block(
            self::CODE,
            (string)__('A banner'),
            self::ICON,
            [
                $this->descriptions->record(
                    self::PICTURE,
                    (string)__('Picture'),
                    $banner,
                    [
                        $this->descriptions->text(
                            'file',
                            (string)__('File below the menu folder of the media folder'),
                            $inRecord,
                            self::PATH_LENGTH,
                            true
                        ),
                        $this->descriptions->number(
                            'w',
                            (string)__('Width it is shown at'),
                            $inRecord,
                            self::MIN_SIDE,
                            self::MAX_SIDE,
                            true
                        ),
                        $this->descriptions->number(
                            'h',
                            (string)__('Height it is shown at'),
                            $inRecord,
                            self::MIN_SIDE,
                            self::MAX_SIDE,
                            true
                        ),
                    ],
                    true
                ),
                $this->descriptions->titles('alt', (string)__('What the picture shows'), $banner),
                $this->descriptions->titles('kicker', (string)__('Kicker'), $banner),
                $this->descriptions->titles('t', (string)__('Heading'), $banner),
                $this->descriptions->titles('cta', (string)__('Call to action'), $banner),
                $this->descriptions->reference(self::LINK, (string)__('Leads to'), $banner, self::LINKS),
                $this->descriptions->choice('tone', (string)__('Tone'), $banner, array_map(
                    fn (string $tone): FieldChoiceInterface => $this->descriptions->option($tone, $this->tone($tone)),
                    self::TONES
                )),
                ...$this->common->whenShown(),
            ]
        );
    }

    /**
     * The wording a tone is read under
     *
     * @param string $tone
     * @return string
     */
    private function tone(string $tone): string
    {
        return $tone === self::DEFAULT_TONE ? (string)__('Light text on a dark picture')
            : (string)__('Dark text on a light picture');
    }

    /**
     * @inheritDoc
     */
    public function getOptionalReferences(): array
    {
        return [self::LINK];
    }

    /**
     * @inheritDoc
     */
    public function write(PartInterface $part, WriteContextInterface $context): ?WrittenBlockInterface
    {
        $values = $part->getValues();
        $storeCode = $context->getStoreCode();
        $source = $values->child(self::PICTURE);
        $picture = $this->pictures->make(
            $context->getStoreId(),
            $source->text('file'),
            $source->number('w'),
            $source->number('h'),
            $this->titles->of($values->texts('alt'), $storeCode, '')
        );
        if ($picture === null) {
            return null;
        }

        return $this->written->block(
            $this->keys->of($part->getId(), $context),
            $part->getId(),
            self::CODE,
            $this->titles->of($values->texts('t'), $storeCode, ''),
            [],
            null,
            $picture,
            $this->link($values, $context),
            [
                'kicker' => $this->titles->of($values->texts('kicker'), $storeCode, ''),
                'cta' => $this->titles->of($values->texts('cta'), $storeCode, ''),
                'tone' => $values->text('tone', self::DEFAULT_TONE),
            ],
            $this->screens->hidden($values, 'hide')
        );
    }

    /**
     * Refuse a picture that is not a file of the menu's folder shown at a size from 1 to 2000 on each side
     *
     * @param ValuesInterface $values
     * @param string $at the place of the picture
     * @return void
     * @throws InvalidTreeException
     */
    private function checkPicture(ValuesInterface $values, string $at): void
    {
        $stored = $values->toArray()[self::PICTURE] ?? null;
        if (!is_array($stored) || ($stored !== [] && array_is_list($stored))) {
            throw new InvalidTreeException(__('A picture names its file, width and height.'), $at);
        }
        $picture = $values->child(self::PICTURE);
        $this->fields->onlyFields($picture, self::PICTURE_FIELDS, $at);
        foreach (self::PICTURE_FIELDS as $field) {
            $this->fields->required($picture, $field, $at);
        }
        $this->fields->text($picture, 'file', self::PATH_LENGTH, $at);
        $file = $picture->text('file');
        if (str_contains($file, '..') || !preg_match(self::FILE_PATTERN, $file)) {
            throw new InvalidTreeException(
                __('A picture is a .jpg, .jpeg, .png, .webp or .gif file below "mega_menu/" in the media folder.'),
                $at . '.file'
            );
        }
        $this->fields->number($picture, 'w', self::MIN_SIDE, self::MAX_SIDE, $at);
        $this->fields->number($picture, 'h', self::MIN_SIDE, self::MAX_SIDE, $at);
    }

    /**
     * Where the banner leads, or no link when it leads nowhere or to something the shop leaves out
     *
     * @param ValuesInterface $values
     * @param WriteContextInterface $context
     * @return WrittenLinkInterface|null
     */
    private function link(ValuesInterface $values, WriteContextInterface $context): ?WrittenLinkInterface
    {
        if (!$values->has(self::LINK)) {
            return null;
        }
        $reference = $values->child(self::LINK);
        $resolved = $this->links->resolverOf($reference->text('k'))->resolve($reference, $context);

        return !$resolved->isAvailable() && $this->config->leavesOutUnavailable() ? null : $resolved->getLink();
    }
}
