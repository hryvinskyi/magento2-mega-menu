<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Console\Command;

use Hryvinskyi\MegaMenu\Console\PrintableText;
use Hryvinskyi\MegaMenuApi\Api\MenuRepositoryInterface;
use Hryvinskyi\MegaMenuApi\Api\PublishingInterface;
use Magento\Framework\Exception\LocalizedException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `hryvinskyi:mega-menu:publish <identifier> [--note=…]` — publishes a menu's draft as `console` and prints the new
 * version's number, or the refusal and exit code 1
 *
 * A menu's name, and a refusal that quotes it, reach the terminal as text: without control characters and with the
 * console's style tags escaped.
 */
class PublishCommand extends Command
{
    public const COMMAND_NAME = 'hryvinskyi:mega-menu:publish';
    public const ACTOR = 'console';
    private const IDENTIFIER = 'identifier';
    private const NOTE = 'note';

    /**
     * @param MenuRepositoryInterface $menus
     * @param PublishingInterface $publishing
     * @param PrintableText $printable Turns a text of the shop's data into one a terminal may print
     */
    public function __construct(
        private readonly MenuRepositoryInterface $menus,
        private readonly PublishingInterface $publishing,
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
            ->setDescription((string)__('Publish the draft of a mega menu'))
            ->addArgument(self::IDENTIFIER, InputArgument::REQUIRED, (string)__('The identifier of the menu'))
            ->addOption(self::NOTE, null, InputOption::VALUE_REQUIRED, (string)__('A note kept with the version'), '');

        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $menu = $this->menus->getByCode($this->text($input->getArgument(self::IDENTIFIER)));
            $note = $this->text($input->getOption(self::NOTE));
            $version = $this->publishing->publish($menu->getId(), self::ACTOR, $note);
        } catch (LocalizedException $refusal) {
            $output->writeln('<error>' . $this->printable->of($refusal->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        $output->writeln((string)__(
            'Published version %1 of “%2”.',
            (int)$version->getNumber(),
            $this->printable->of($menu->getName())
        ));

        return Command::SUCCESS;
    }

    /**
     * The text an argument or option was given, '' when it was not
     *
     * @param mixed $value
     * @return string
     */
    private function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
