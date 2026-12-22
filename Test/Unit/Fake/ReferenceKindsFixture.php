<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Catalogue\CategoryFact;
use Hryvinskyi\MegaMenu\Model\Catalogue\PageFact;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\AddressLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\CategoryLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\NoLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\PageLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\RootLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\Kind\TabLinkKind;
use Hryvinskyi\MegaMenu\Model\Reference\LinkKinds;
use Hryvinskyi\MegaMenu\Model\Reference\ReferenceFields;
use Hryvinskyi\MegaMenu\Model\Reference\UnfinishedAddress;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\ValuesInterface;

/**
 * The six kinds of reference as the container builds them, over a small shop held in memory
 *
 * The shop's links start from `https://shop.test/de/`; its root category is 2. Category 12 "Bags" is active at
 * `women/bags`, served at `/women/bags.html`; category 13 "Last season" exists and is inactive. The store view shows
 * the page `contact` ("Contact us"); the page `imprint` exists only in another store view.
 */
class ReferenceKindsFixture
{
    public const BASE = 'https://shop.test/de/';

    /**
     * The six kinds, over the small shop above or over the shop a test gives
     *
     * @param CategoryReaderFake|null $categories
     * @param PageReaderFake|null $pages
     * @return LinkKinds
     */
    public static function kinds(?CategoryReaderFake $categories = null, ?PageReaderFake $pages = null): LinkKinds
    {
        $categories ??= new CategoryReaderFake(
            [
                new CategoryFact(12, 3, 'Bags', self::BASE . 'women/bags.html', true, true, ''),
                new CategoryFact(13, 3, 'Last season', self::BASE . 'last-season.html', false, true, ''),
            ],
            [12 => 'women/bags'],
            [12 => '/women/bags.html']
        );
        $pages ??= new PageReaderFake(
            [
                new PageFact('contact', 'Contact us', self::BASE . 'contact', true),
                new PageFact('fair', 'Summer fair', self::BASE . 'fair', false),
            ],
            ['imprint']
        );
        $fields = new ReferenceFields();
        $links = new ResolvedLinkFactoryFake();
        $descriptions = new DescriptionFactoryFake();
        $searches = new SearchFactoryFake();

        return new LinkKinds([
            new CategoryLinkKind($fields, $categories, $categories, $links, $descriptions, $descriptions, $searches),
            new PageLinkKind($fields, $pages, $links, $descriptions, $descriptions, $searches),
            new AddressLinkKind(
                $fields,
                new UnfinishedAddress(),
                new StoreAddressFake(self::BASE),
                $links,
                $descriptions,
                $descriptions
            ),
            new NoLinkKind($fields, $links, $descriptions),
            new RootLinkKind($fields, $categories, $links, $descriptions),
            new TabLinkKind($fields, $links, $descriptions),
        ]);
    }

    /**
     * A reference as the tree parser reads it
     *
     * @param array<string,mixed> $reference
     * @return ValuesInterface
     */
    public static function values(array $reference): ValuesInterface
    {
        return (new ValuesReader(new TreeFactoryFake()))->read($reference, 'link');
    }
}
