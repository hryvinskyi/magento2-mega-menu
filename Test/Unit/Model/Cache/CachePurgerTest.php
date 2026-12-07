<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Unit\Model\Cache;

use Hryvinskyi\MegaMenu\Model\Cache\CachePurger;
use Hryvinskyi\MegaMenu\Model\Cache\TagsToClean;
use Hryvinskyi\MegaMenu\Model\Cache\TagsToCleanFactory;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\DataObject\IdentityInterface;
use Magento\Framework\Event\ManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * A purge cleans exactly the tags it is given, and nothing at all when it is given none: the application cache
 * cleaned with no tag would empty itself whole
 */
class CachePurgerTest extends TestCase
{
    /**
     * @return array<string, array{list<string>, list<list<string>>, list<list<string>>}>
     */
    public static function purges(): array
    {
        return [
            'no tag cleans nothing and announces nothing' => [[], [], []],
            'tags are cleaned and announced' => [
                ['mgm_1', 'mgm_s_1'],
                [['mgm_1', 'mgm_s_1']],
                [['mgm_1', 'mgm_s_1']],
            ],
        ];
    }

    /**
     * @param list<string> $tags
     * @param list<list<string>> $cleaned the tags of each cleaning of the application cache
     * @param list<list<string>> $announced the tags of each `clean_cache_by_tags` event
     */
    #[DataProvider('purges')]
    public function testAPurgeCleansAndAnnouncesTheTagsItIsGiven(array $tags, array $cleaned, array $announced): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $cleanings = [];
        $cache->method('clean')->willReturnCallback(function (array $tags = []) use (&$cleanings): bool {
            $cleanings[] = $tags;

            return true;
        });
        $events = $this->createMock(ManagerInterface::class);
        $announcements = [];
        $events->method('dispatch')->willReturnCallback(
            function (string $name, array $data = []) use (&$announcements): void {
                $object = $data['object'] ?? null;
                if ($name === 'clean_cache_by_tags' && $object instanceof IdentityInterface) {
                    $announcements[] = $object->getIdentities();
                }
            }
        );
        $objects = $this->createMock(TagsToCleanFactory::class);
        $objects->method('create')->willReturnCallback(static fn (): TagsToClean => new TagsToClean());

        (new CachePurger($cache, $events, $objects))->purge($tags);

        self::assertSame($cleaned, $cleanings);
        self::assertSame($announced, $announcements);
    }
}
