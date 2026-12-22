<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Fake;

use Hryvinskyi\MegaMenu\Model\Check\CheckSubject;
use Hryvinskyi\MegaMenu\Model\Check\Finding;
use Hryvinskyi\MegaMenu\Model\Menu\MenuDesignReader;
use Hryvinskyi\MegaMenu\Model\Tree\Part;
use Hryvinskyi\MegaMenu\Model\Tree\Tree;
use Hryvinskyi\MegaMenu\Model\Tree\ValuesReader;
use Hryvinskyi\MegaMenu\Model\Version\DraftContent;
use Hryvinskyi\MegaMenuApi\Api\Check\FindingFactoryInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\CheckSubjectInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Check\FindingTone;
use Hryvinskyi\MegaMenuApi\Api\Data\Tree\PartInterface;

/**
 * What a test of the checks gives them: a draft on screen of parts written out by hand, findings made as the
 * generated factory makes them, and the findings read back as plain rows
 */
class CheckFixture implements FindingFactoryInterface
{
    public const MENU = 7;

    /**
     * A part of a draft, with its own fields and the parts inside it
     *
     * @param string $id
     * @param string $kind
     * @param array<string, mixed> $fields as the stored tree holds them
     * @param list<PartInterface> $children
     * @return PartInterface
     */
    public static function part(string $id, string $kind, array $fields = [], array $children = []): PartInterface
    {
        return new Part($id, $kind, (new ValuesReader(new TreeFactoryFake()))->read($fields, $id), $children);
    }

    /**
     * A draft on screen whose top level holds these parts, kept for the preview under a token, checked for these
     * store views
     *
     * @param list<PartInterface> $parts
     * @param list<int> $storeIds
     * @param string $draftToken
     * @return CheckSubjectInterface
     */
    public static function subject(
        array $parts,
        array $storeIds = [1],
        string $draftToken = 'kept'
    ): CheckSubjectInterface {
        $content = (new DraftContent())->withContent(
            new Tree($parts),
            (new MenuDesignReader(new MenuFactoryFake()))->defaults(),
            null
        );

        return (new CheckSubject())->withSubject(self::MENU, $content, $storeIds, $draftToken);
    }

    /**
     * Findings read back as rows: code, tone, part, store view and facts
     *
     * @param list<FindingInterface> $findings
     * @return list<array{string, string, string|null, int|null, array<string, string|int|bool|null>}>
     */
    public static function rows(array $findings): array
    {
        return array_map(
            static fn (FindingInterface $finding): array => [
                $finding->getCode(),
                $finding->getTone()->value,
                $finding->getPartId(),
                $finding->getStoreId(),
                $finding->getFacts(),
            ],
            $findings
        );
    }

    public function create(
        string $code,
        FindingTone $tone,
        ?string $partId = null,
        ?int $storeId = null,
        array $facts = []
    ): FindingInterface {
        return (new Finding())->withFinding($code, $tone, $partId, $storeId, $facts);
    }
}
