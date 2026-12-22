<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Editing;

use Hryvinskyi\MegaMenu\Test\Unit\Fake\DescriptionFixture;
use Hryvinskyi\MegaMenu\Test\Unit\Fake\TreeFixture;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldDescriptionInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Editing\FieldType;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidTreeException;
use Hryvinskyi\MegaMenuApi\Api\Tree\Place;
use PHPUnit\Framework\TestCase;

/**
 * What a kind says about itself is what the same kind demands of a part: a screen that obeys the description writes
 * a menu the engine accepts, and a screen that leaves a described field out is told which field it was
 */
class DescriptionAndCheckAgreeTest extends TestCase
{
    public function testAPartHoldingEveryFieldItsDescriptionRequiresIsAPartItsOwnKindAccepts(): void
    {
        $shop = new DescriptionFixture();
        $accepted = [];

        foreach ($shop->descriptions->parts() as $description) {
            $code = $description->getCode();
            $part = $shop->part($code, $shop->filled($description));
            $kind = $shop->parts->of($code);
            self::assertNotNull($kind);
            $kind->check($part, 'p');
            $accepted[] = $code;
        }

        self::assertSame(
            DescriptionFixture::codes($shop->descriptions->parts()),
            self::sorted($accepted),
            'every kind the shop has accepted a part built from its own description'
        );
    }

    /**
     * @param list<string> $codes
     * @return list<string>
     */
    private static function sorted(array $codes): array
    {
        sort($codes);

        return $codes;
    }

    public function testAPartMissingAFieldItsDescriptionRequiresIsRefusedNamingThatField(): void
    {
        $shop = new DescriptionFixture();

        foreach ($shop->descriptions->parts() as $description) {
            $code = $description->getCode();
            $kind = $shop->parts->of($code);
            self::assertNotNull($kind);
            foreach ($description->getFields() as $field) {
                if (!$field->isRequired()) {
                    continue;
                }
                $values = $shop->filled($description);
                unset($values[$field->getName()]);
                $where = sprintf('"%s" without "%s"', $code, $field->getName());
                try {
                    $kind->check($shop->part($code, $values), 'p');
                    self::fail($where . ' was accepted');
                } catch (InvalidTreeException $refusal) {
                    self::assertSame('p.' . $field->getName(), $refusal->getPath(), $where);
                }
            }
        }
    }

    public function testANewProductsBlockIsWholeAsItsKindStartsItHeadedByTheSourceItShows(): void
    {
        $shop = new DescriptionFixture();
        $kind = $shop->parts->of('products');
        self::assertNotNull($kind);
        $starting = $shop->partKind('products')->getStartingValues();

        $kind->check($shop->part('products', $starting), 'p');

        self::assertSame(
            ['src' => DescriptionFixture::SOURCE, 't' => ['*' => 'Picked by hand']],
            ['src' => $starting['src'] ?? null, 't' => $starting['t'] ?? null]
        );
    }

    public function testANewCategoryGroupIsWholeAsItsKindStartsItHoldingTheTopCategoriesThatHaveProducts(): void
    {
        $shop = new DescriptionFixture();
        $kind = $shop->parts->of('cats');
        self::assertNotNull($kind);
        $starting = $shop->partKind('cats')->getStartingValues();

        $kind->check($shop->part('cats', $starting), 'p');

        self::assertSame(
            ['root' => ['k' => 'root'], 't' => ['*' => 'Categories'], 'hideEmpty' => true],
            $starting
        );
    }

    public function testACategoryGroupIsHeadedOnlyInAColumnBecauseAmongItemsItsCategoriesStandInItsPlace(): void
    {
        $shop = new DescriptionFixture();

        self::assertSame(
            [Place::Column],
            $shop->field($shop->partKind('cats'), 't')->getShownWhen()?->getPlaces()
        );
    }

    public function testANewBlockOfLinksIsHeadedAndWholeAsItsKindStartsIt(): void
    {
        $shop = new DescriptionFixture();
        $kind = $shop->parts->of('links');
        self::assertNotNull($kind);
        $starting = $shop->partKind('links')->getStartingValues();

        $kind->check($shop->part('links', $starting), 'p');

        self::assertSame(['t' => ['*' => 'Links']], $starting);
    }

    public function testANewBannerIsWholeOnceAPictureIsChosenAndSaysSomethingOverIt(): void
    {
        $shop = new DescriptionFixture();
        $kind = $shop->parts->of('banner');
        self::assertNotNull($kind);
        $starting = $shop->partKind('banner')->getStartingValues();

        $kind->check(
            $shop->part('banner', $starting + ['img' => ['file' => 'wysiwyg/a.jpg', 'w' => 280, 'h' => 350]]),
            'p'
        );

        $heading = $starting['t'] ?? null;
        $action = $starting['cta'] ?? null;
        self::assertIsArray($heading);
        self::assertIsArray($action);
        self::assertNotSame('', $heading['*'] ?? '', 'a new banner has a heading');
        self::assertNotSame('', $action['*'] ?? '', 'a new banner has a call to action');
    }

    public function testTheOnlyPlacesAKindsDescriptionNamesAreThePlacesItsOwnKindAcceptsItIn(): void
    {
        $shop = new DescriptionFixture();

        foreach ($shop->descriptions->parts() as $description) {
            $code = $description->getCode();
            $kind = $shop->parts->of($code);
            self::assertNotNull($kind);
            $values = $shop->part($code, $shop->filled($description))->getValues();
            foreach (Place::cases() as $place) {
                $named = in_array($place, $description->getPlaces(), true);
                $accepted = true;
                try {
                    $kind->checkPlace($values, $place, 0, 'p');
                } catch (InvalidTreeException) {
                    $accepted = false;
                }
                self::assertSame(
                    $named,
                    $accepted,
                    sprintf('"%s" in the place "%s"', $code, $place->value)
                );
            }
        }
    }

    public function testAKindStandingInAColumnTakesALinkInsideItOnlyWhereItsDescriptionSaysItHoldsParts(): void
    {
        $shop = new DescriptionFixture();
        $checked = 0;

        foreach ($shop->descriptions->parts() as $description) {
            if (!in_array(Place::Column, $description->getPlaces(), true)) {
                continue;
            }
            $inside = $shop->stored($description->getCode(), ['kids' => [$shop->stored('link')]]);
            $document = TreeFixture::menu([
                $shop->stored('item', [
                    'sub' => 'mega',
                    'kids' => [$shop->stored('col', ['kids' => [$inside]])],
                ]),
            ]);
            $accepted = true;
            try {
                $shop->parser->parse($document);
            } catch (InvalidTreeException) {
                $accepted = false;
            }
            self::assertSame(
                $description->getPlaceOfChildren() === Place::Block,
                $accepted,
                sprintf('a link inside "%s"', $description->getCode())
            );
            $checked++;
        }

        self::assertGreaterThan(0, $checked, 'the shop has kinds that stand in a column');
    }

    public function testTheOnlyPlacesAndDepthsASubmenusDescriptionNamesAreThoseItOpensIn(): void
    {
        $shop = new DescriptionFixture();

        foreach ($shop->descriptions->submenus() as $description) {
            $submenu = $shop->submenus->get($description->getCode());
            foreach (Place::cases() as $place) {
                foreach ([0, 1, 2, 3] as $depth) {
                    $named = in_array($place, $description->getPlaces(), true)
                        && ($description->getMaxDepth() === null || $depth < $description->getMaxDepth());
                    self::assertSame(
                        $named,
                        $submenu->opensIn($place, $depth),
                        sprintf('"%s" in "%s" under %d parts', $description->getCode(), $place->value, $depth)
                    );
                }
            }
        }
    }

    public function testAnItemIsRefusedWithoutTheFieldsItsSubmenuRequiresAndAcceptedWithThem(): void
    {
        $shop = new DescriptionFixture();
        $item = $shop->partKind('item');
        $kind = $shop->parts->of('item');
        self::assertNotNull($kind);

        foreach ($shop->descriptions->submenus() as $submenu) {
            $values = $shop->filled($item);
            $values['sub'] = $submenu->getCode();
            foreach ($submenu->getRequiredFields() as $name) {
                $values[$name] = $shop->value($shop->field($item, $name));
            }
            $kind->check($shop->part('item', $values), 'p');

            foreach ($submenu->getRequiredFields() as $name) {
                $without = $values;
                unset($without[$name]);
                $where = sprintf('an item opening "%s" without "%s"', $submenu->getCode(), $name);
                try {
                    $kind->check($shop->part('item', $without), 'p');
                    self::fail($where . ' was accepted');
                } catch (InvalidTreeException $refusal) {
                    self::assertSame('p.' . $name, $refusal->getPath(), $where);
                }
            }
        }
    }

    public function testEveryValueAChoiceFieldOffersIsAValueItsOwnKindAccepts(): void
    {
        $shop = new DescriptionFixture();
        $offered = 0;

        foreach ($shop->descriptions->parts() as $description) {
            $code = $description->getCode();
            $kind = $shop->parts->of($code);
            self::assertNotNull($kind);
            foreach ($description->getFields() as $field) {
                if ($field->getType() !== FieldType::Choice) {
                    continue;
                }
                foreach ($field->getChoices() as $choice) {
                    $values = $shop->filled($description);
                    $values[$field->getName()] = $choice->getValue();
                    if ($field->getName() === $description->getSubmenuField()) {
                        $values += $shop->submenuFields($description, $choice->getValue());
                    }
                    $offered++;
                    $kind->check($shop->part($code, $values), 'p');
                }
            }
        }

        self::assertGreaterThan(0, $offered, 'the shop offers choices to check');
    }

    public function testAChoiceFieldOffersEveryCodeOfThePoolItsValuesComeFrom(): void
    {
        $shop = new DescriptionFixture();

        self::assertSame(
            $shop->submenus->codes(),
            self::values($shop, 'item', 'sub'),
            'what may open under an item'
        );
        self::assertSame(
            DescriptionFixture::ORDERS,
            self::values($shop, 'cats', 'sort'),
            'the orders a category group may use'
        );
        self::assertSame(
            [DescriptionFixture::SOURCE],
            self::values($shop, 'products', 'src'),
            'the ways a products block may choose its products'
        );
    }

    public function testARecordOfACategoryGroupsOwnTitlesNamesTheCategoryItStandsFor(): void
    {
        $shop = new DescriptionFixture();
        $group = $shop->partKind('cats');
        $overrides = $shop->field($group, 'ov');
        $kind = $shop->parts->of('cats');
        self::assertNotNull($kind);

        self::assertSame(FieldType::RecordList, $overrides->getType(), 'a group holds a list of its own titles');
        self::assertSame('cat', $overrides->getKeyField(), 'each one is identified by the category it stands for');

        $values = $shop->filled($group);
        $values['ov'] = [$shop->recordOf($overrides)];
        $kind->check($shop->part('cats', $values), 'p');

        $values['ov'] = [[]];
        $this->expectException(InvalidTreeException::class);
        $kind->check($shop->part('cats', $values), 'p');
    }

    public function testATitleLeftEmptyStandsInForTheThingAReferenceOfItsOwnKindLeadsTo(): void
    {
        $shop = new DescriptionFixture();
        $standing = [];

        foreach ($shop->descriptions->parts() as $description) {
            foreach ($description->getFields() as $field) {
                $named = $field->getFallbackField();
                if ($named === null) {
                    continue;
                }
                self::assertSame(FieldType::Titles, $field->getType(), 'only a title stands in for a thing');
                self::assertSame(
                    FieldType::Reference,
                    $shop->field($description, $named)->getType(),
                    'it names a reference of its own kind'
                );
                $standing[$description->getCode()] = $named;
            }
        }
        ksort($standing);

        self::assertSame(
            ['item' => 'link', 'link' => 'link'],
            $standing,
            'an item and a link show what they lead to; the heading of a block or a group left empty shows nothing'
        );
    }

    public function testEveryFieldOfAKindsOwnDesignAcceptsTheValuesItOffersAndRefusesOneOutsideThem(): void
    {
        $shop = new DescriptionFixture();
        $designed = [];

        foreach ($shop->descriptions->parts() as $description) {
            $code = $description->getCode();
            foreach ($description->getDesignFields() as $field) {
                $place = $shop->placeOf($description, $field);
                foreach (self::designCases($shop, $field) as [$accepted, $refused, $at]) {
                    $where = sprintf('"%s" in the place "%s" with %s', $code, $place->value, json_encode($accepted));
                    self::assertSame($accepted, $shop->designs->check($code, $accepted, $place, 'p'), $where);
                    try {
                        $shop->designs->check($code, $refused, $place, 'p');
                        self::fail(sprintf('"%s" with %s was accepted', $code, json_encode($refused)));
                    } catch (InvalidTreeException $refusal) {
                        self::assertSame('p.' . $at, $refusal->getPath(), $where);
                    }
                }
                $designed[$code] = true;
            }
        }

        self::assertSame(
            ['banner', 'cats', 'cms', 'col', 'filter', 'item', 'links', 'products'],
            self::sorted(array_keys($designed)),
            'the kinds with a design of their own'
        );
    }

    public function testWhatAnItemShowsBesideItsTitleOffersEachIconSetOfTheShopByTheNameAPersonReads(): void
    {
        $sets = [];
        foreach ((new DescriptionFixture())->partKind('item')->getDesignFields() as $record) {
            foreach ($record->getName() === 'ic' ? $record->getFields() : [] as $field) {
                foreach ($field->getName() === 'set' ? $field->getChoices() : [] as $choice) {
                    $sets[$choice->getValue()] = $choice->getLabel();
                }
            }
        }

        self::assertSame(['strokes' => 'Line icons'], $sets);
    }

    /**
     * For each value a design field offers: a design holding it, the same design holding a value outside the field,
     * and the place of that value
     *
     * A field inside a record stands beside the values its condition names and its record's required members.
     *
     * @return list<array{array<string, mixed>, array<string, mixed>, string}>
     */
    private static function designCases(DescriptionFixture $shop, FieldDescriptionInterface $field): array
    {
        $name = $field->getName();
        if ($field->getType() !== FieldType::Record) {
            return array_map(
                static fn (mixed $value): array => [[$name => $value], [$name => $shop->outside($field)], $name],
                $shop->offered($field)
            );
        }
        $cases = [];
        foreach ($field->getFields() as $member) {
            $beside = [];
            foreach ($member->getShownWhen()?->getValues() ?? [] as $sibling => $values) {
                $beside[$sibling] = $values[0];
            }
            $at = $name . '.' . $member->getName();
            foreach ($shop->offered($member) as $value) {
                $cases[] = [
                    [$name => $shop->recordOf($field, [$member->getName() => $value] + $beside)],
                    [$name => $shop->recordOf($field, [$member->getName() => $shop->outside($member)] + $beside)],
                    $at,
                ];
            }
        }

        return $cases;
    }

    /**
     * The values a choice field of a kind offers
     *
     * @param DescriptionFixture $shop
     * @param string $code
     * @param string $name
     * @return list<string>
     */
    private static function values(DescriptionFixture $shop, string $code, string $name): array
    {
        return array_map(
            static fn (object $choice): string => $choice->getValue(),
            $shop->field($shop->partKind($code), $name)->getChoices()
        );
    }
}
