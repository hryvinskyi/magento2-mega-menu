<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Test\Integration\Model\Storefront;

use Hryvinskyi\MegaMenu\Model\Storefront\ThemeFamilies;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\Objects;
use Hryvinskyi\MegaMenu\Test\Integration\Fixture\ThemeFamilyFake;
use Hryvinskyi\MegaMenuApi\Api\Storefront\ThemeFamiliesInterface;
use Magento\Framework\App\Config\MutableScopeConfigInterface;
use Magento\Framework\ObjectManager\ConfigInterface;
use Magento\Framework\View\Design\ThemeInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Theme\Model\ResourceModel\Theme\CollectionFactory;
use Magento\TestFramework\Helper\Bootstrap;
use PHPUnit\Framework\TestCase;

/**
 * A store view's theme family is the first registered family that matches the theme configured for the store view
 */
class ThemeFamiliesTest extends TestCase
{
    private const THEME_ID = 'design/theme/theme_id';

    /**
     * @var string|null
     */
    private ?string $themeBefore = null;

    protected function setUp(): void
    {
        $value = $this->config()->getValue(self::THEME_ID, ScopeInterface::SCOPE_STORE, 'default');
        $this->themeBefore = is_scalar($value) ? (string)$value : null;
    }

    protected function tearDown(): void
    {
        $this->config()->setValue(self::THEME_ID, $this->themeBefore, ScopeInterface::SCOPE_STORE, 'default');
    }

    public function testTheFamilyOfAStoreViewFollowsTheThemeConfiguredForIt(): void
    {
        $objects = Bootstrap::getObjectManager();
        [$configuredTheme, $anotherTheme] = $this->twoStorefrontThemes();
        $this->config()->setValue(
            self::THEME_ID,
            (string)$configuredTheme->getId(),
            ScopeInterface::SCOPE_STORE,
            'default'
        );
        $arguments = Objects::get(ConfigInterface::class)->getArguments(ThemeFamilies::class);
        $registered = is_array($arguments) && is_array($arguments['families'] ?? null) ? $arguments['families'] : [];
        $objects->configure([
            'MegaMenuTestFamilyOfAnotherTheme' => [
                'type' => ThemeFamilyFake::class,
                'arguments' => ['code' => 'of_another_theme', 'themePath' => $anotherTheme->getThemePath()],
            ],
            'MegaMenuTestFamilyOfTheConfiguredTheme' => [
                'type' => ThemeFamilyFake::class,
                'arguments' => ['code' => 'of_the_configured_theme', 'themePath' => $configuredTheme->getThemePath()],
            ],
            ThemeFamilies::class => [
                'arguments' => [
                    'families' => [
                        'of_another_theme' => ['instance' => 'MegaMenuTestFamilyOfAnotherTheme'],
                        'of_the_configured_theme' => ['instance' => 'MegaMenuTestFamilyOfTheConfiguredTheme'],
                    ],
                ],
            ],
        ]);

        try {
            $family = Objects::create(ThemeFamiliesInterface::class)->ofStore(1);
        } finally {
            $objects->configure([ThemeFamilies::class => ['arguments' => ['families' => $registered]]]);
        }

        self::assertSame('of_the_configured_theme', $family?->getCode());
    }

    /**
     * Two storefront themes of the installation: one the store view does not have now, which the test configures
     * for it, and another, preferably the one it has now
     *
     * @return array{ThemeInterface, ThemeInterface}
     */
    private function twoStorefrontThemes(): array
    {
        $themes = [];
        $collection = Objects::get(CollectionFactory::class)->create()->filterPhysicalThemes();
        foreach ($collection->getItems() as $theme) {
            if ($theme instanceof ThemeInterface && $theme->getThemePath()) {
                $themes[(string)$theme->getId()] = $theme;
            }
        }
        if (count($themes) < 2) {
            self::fail(
                'The installation has fewer than two storefront themes, so the theme configured for a store view '
                . 'cannot be told apart from the theme it had.'
            );
        }
        $current = $this->themeBefore ?? '';
        $configured = null;
        foreach ($themes as $id => $theme) {
            if ((string)$id !== $current) {
                $configured = $theme;
                break;
            }
        }
        if ($configured === null) {
            self::fail('No storefront theme differs from the one the store view has.');
        }
        $others = array_values(array_filter(
            $themes,
            static fn (ThemeInterface $theme): bool => $theme !== $configured
        ));

        return [$configured, $themes[$current] ?? $others[0]];
    }

    private function config(): MutableScopeConfigInterface
    {
        return Objects::get(MutableScopeConfigInterface::class);
    }
}
