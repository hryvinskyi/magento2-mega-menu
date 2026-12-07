<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Console\Command;

use Hryvinskyi\MegaMenu\Console\PrintableText;
use Hryvinskyi\MegaMenuApi\Api\Data\MenuInterface;
use Hryvinskyi\MegaMenuApi\Api\HeaderPlacementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuManagementInterface;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Framework\Phrase;
use Magento\Store\Api\StoreRepositoryInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `hryvinskyi:mega-menu:place <identifier> [--store=<code>]… [--manual]` — places a menu as `console`: in the header
 * of the store views named by their codes, or by hand with `--manual`; prints where the menu is now, or the refusal
 * and exit code 1
 *
 * A menu's name, the codes of its store views, and a refusal that quotes any of them, reach the terminal as text:
 * without control characters and with the console's style tags escaped.
 */
class PlaceCommand extends Command
{
    public const COMMAND_NAME = 'hryvinskyi:mega-menu:place';
    private const IDENTIFIER = 'identifier';
    private const STORE = 'store';
    private const MANUAL = 'manual';

    /**
     * @param MenuRepositoryInterface $menus
     * @param MenuManagementInterface $management
     * @param StoreRepositoryInterface $stores Turns store view codes into ids and back
     * @param HeaderPlacementInterface $headers
     * @param PrintableText $printable Turns a text of the shop's data into one a terminal may print
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly MenuManagementInterface $management,
        private readonly StoreRepositoryInterface $stores,
        private readonly HeaderPlacementInterface $headers,
        private readonly PrintableText $printable
    ) {
        parent::__construct();
    }

    /**
     * @inheritDoc
     */
    protected function configure(): void
    {
        $this->setName(self::COMMAND_NAME)
            ->setDescription((string)__('Place a mega menu in the header of store views, or by hand'))
            ->addArgument(self::IDENTIFIER, InputArgument::REQUIRED, (string)__('The identifier of the menu'))
            ->addOption(
                self::STORE,
                null,
                InputOption::VALUE_REQUIRED | InputOption::VALUE_IS_ARRAY,
                (string)__('The code of a store view the menu serves; repeat it for more')
            )
            ->addOption(
                self::MANUAL,
                null,
                InputOption::VALUE_NONE,
                (string)__('Place the menu by hand: a widget or a layout block prints it')
            );

        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $identifier = $input->getArgument(self::IDENTIFIER);
            $menu = $this->menus->getByCode(is_string($identifier) ? $identifier : '');
            $placed = $this->management->place(
                $menu->getId(),
                $input->getOption(self::MANUAL) === true ? MenuInterface::PLACE_MANUAL : MenuInterface::PLACE_HEADER,
                $this->storeIds($input->getOption(self::STORE)),
                PublishCommand::ACTOR
            );
        } catch (LocalizedException $refusal) {
            $output->writeln('<error>' . $this->printable->of($refusal->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        foreach ($this->whereItIs($placed) as $line) {
            $output->writeln((string)$line);
        }

        return Command::SUCCESS;
    }

    /**
     * The ids of the store views named by their codes
     *
     * @param mixed $codes
     * @return list<int>
     * @throws NoSuchEntityException When no store view has one of the codes
     */
    private function storeIds(mixed $codes): array
    {
        $storeIds = [];
        foreach (is_array($codes) ? array_filter($codes, 'is_string') : [] as $code) {
            try {
                $storeIds[] = (int)$this->stores->get($code)->getId();
            } catch (NoSuchEntityException $unknown) {
                throw new NoSuchEntityException(__('No store view has the code "%1".', $code), $unknown);
            }
        }

        return $storeIds;
    }

    /**
     * The lines that say where a menu is placed now
     *
     * @param MenuInterface $menu
     * @return list<Phrase>
     * @throws NoSuchEntityException
     */
    private function whereItIs(MenuInterface $menu): array
    {
        $codes = implode(', ', array_map(
            fn (int $storeId): string => $this->printable->of((string)$this->stores->getById($storeId)->getCode()),
            $menu->getStoreIds()
        ));
        $name = $this->printable->of($menu->getName());
        $lines = [match ($menu->getPlace()) {
            MenuInterface::PLACE_HEADER => __('“%1” is placed in the header of %2.', $name, $codes),
            default => __('“%1” is placed by hand: a widget or a layout block prints it.', $name),
        }];
        if ($menu->getPlace() === MenuInterface::PLACE_HEADER && $this->headers->storeIdsOf($menu->getId()) === []) {
            $lines[] = __('It takes those headers when it is published.');
        }

        return $lines;
    }
}
