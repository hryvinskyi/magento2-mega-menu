<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Check\Address\Adapter;

use Hryvinskyi\MegaMenu\Model\Check\Address\PathLookupInterface;
use Hryvinskyi\MegaMenu\Model\Check\Address\PathVerdict;
use Magento\Framework\App\Area;
use Magento\Framework\App\RouterList;
use Magento\Framework\ObjectManager\ConfigLoaderInterface;

/**
 * Leaves every path to a visit while the storefront has a router whose pages no lookup knows, such as one that
 * answers a blog's posts
 *
 * The routers are read from the storefront's container configuration, which has one form as it is read and another
 * once it is compiled. A configuration in neither form leaves the paths to a visit too: calling a good link broken is
 * worse than waiting for the night.
 */
class OtherRouters implements PathLookupInterface
{
    private const ARGUMENTS = 'arguments';
    private const ROUTERS = 'routerList';
    private const COMPILED_FORMS = ['_v_', '_vac_'];

    /**
     * @param ConfigLoaderInterface $configuration
     * @param array<string,bool> $known The codes of the routers whose pages the other lookups know
     */
    public function __construct(
        private readonly ConfigLoaderInterface $configuration,
        private readonly array $known = []
    ) {
    }

    /**
     * @inheritDoc
     */
    public function getVerdict(): PathVerdict
    {
        return PathVerdict::Undecided;
    }

    /**
     * @inheritDoc
     */
    public function among(int $storeId, array $paths): array
    {
        $routers = $this->routers();
        if ($routers === []) {
            return $paths;
        }
        foreach ($routers as $code => $router) {
            $off = is_array($router) && ($router['disable'] ?? false);
            if (!$off && !($this->known[$code] ?? false)) {
                return $paths;
            }
        }

        return [];
    }

    /**
     * The routers of the storefront by their codes
     *
     * @return array<array-key,mixed> Empty when the configuration cannot be read
     */
    private function routers(): array
    {
        $configuration = $this->configuration->load(Area::AREA_FRONTEND);
        $read = $this->member($this->member($configuration, RouterList::class), self::ARGUMENTS);
        $compiled = $this->member($this->member($configuration, self::ARGUMENTS), RouterList::class);
        $routers = $this->member($read, self::ROUTERS);
        foreach (self::COMPILED_FORMS as $form) {
            $routers = $routers !== [] ? $routers : $this->member($this->member($compiled, self::ROUTERS), $form);
        }

        return $routers;
    }

    /**
     * A member of a configuration that is a list or a map itself
     *
     * @param array<array-key,mixed> $configuration
     * @param string $name
     * @return array<array-key,mixed>
     */
    private function member(array $configuration, string $name): array
    {
        $member = $configuration[$name] ?? null;

        return is_array($member) ? $member : [];
    }
}
