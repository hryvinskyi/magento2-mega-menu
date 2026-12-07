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
