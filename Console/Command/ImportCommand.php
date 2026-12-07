<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Console\Command;

use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\ArrivedMenuInterface;
use Hryvinskyi\MegaMenuApi\Api\Data\Transfer\MissingLinkInterface;
use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidExportException;
use Hryvinskyi\MegaMenuApi\Api\MenuImportInterface;
use Hryvinskyi\MegaMenuApi\Api\MissingLinkChoice;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Filesystem\DriverInterface;
use Hryvinskyi\MegaMenu\Console\PrintableText;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * `hryvinskyi:mega-menu:import <file> [--keep-missing-as-address]` — imports the menus of an export file as
 * `console` and prints one line per menu created and one per missing link with what became of it, or the refusal
 * and exit code 1
 *
 * A missing link is left out unless the option asks to keep it as an address. No more of the file is read than the
 * import takes, so a file far too large is refused without being loaded whole. Every text that comes from the file
 * (a refusal naming its first member or a place, a menu's name, a link's label, address and places) is printed
 * without control characters and with the console's style tags escaped, so a file can neither send sequences to the
 * terminal nor restyle the output.
 */
class ImportCommand extends Command
{
    public const COMMAND_NAME = 'hryvinskyi:mega-menu:import';
    public const ACTOR = 'console';
    private const FILE = 'file';
    private const KEEP = 'keep-missing-as-address';
    private const PLACES_JOINT = '; ';

    /**
     * @param MenuImportInterface $import
     * @param DriverInterface $files
     * @param PrintableText $printable Turns a text of the file into one a terminal may print
     */
    public function __construct(
        private readonly MenuImportInterface $import,
        private readonly DriverInterface $files,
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
            ->setDescription((string)__('Import the mega menus of an export file as drafts'))
            ->addArgument(self::FILE, InputArgument::REQUIRED, (string)__('The export file'))
            ->addOption(
                self::KEEP,
                null,
                InputOption::VALUE_NONE,
                (string)__('Keep a link to something this shop does not have as an address, where it can be kept')
            );

        parent::configure();
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $keep = $input->getOption(self::KEEP) === true;
        try {
            $json = $this->contentOf($input->getArgument(self::FILE));
            $preview = $this->import->preview($json);
            $choice = $keep ? MissingLinkChoice::KeepAddress : MissingLinkChoice::LeaveOut;
            $choices = [];
            foreach ($preview->getMissingLinks() as $link) {
                $choices[$link->getKey()] = $choice;
            }
            $created = $this->import->import($json, $choices, self::ACTOR);
        } catch (InvalidExportException $fault) {
            $output->writeln(
                '<error>' . __(
                    '%1 The fault is at %2.',
                    $this->printable->of($fault->getMessage()),
                    $this->printable->of($fault->getPath())
                ) . '</error>'
            );

            return Command::FAILURE;
        } catch (LocalizedException $refusal) {
            $output->writeln('<error>' . $this->printable->of($refusal->getMessage()) . '</error>');

            return Command::FAILURE;
        }
        foreach ($created as $arrived) {
            $output->writeln($this->menuLine($arrived));
        }
        foreach ($preview->getMissingLinks() as $link) {
            $output->writeln($this->linkLine($link, $keep));
        }

        return Command::SUCCESS;
    }

    /**
     * The text of the file, no more of it than the import reads
     *
     * @param mixed $path
     * @return string
     * @throws LocalizedException When the file cannot be read
     */
    private function contentOf(mixed $path): string
    {
        $handle = $this->files->fileOpen(is_string($path) ? $path : '', 'r');
        try {
            return $this->files->fileRead($handle, MenuImportInterface::MAX_BYTES + 1);
        } finally {
            $this->files->fileClose($handle);
        }
    }

    /**
     * The line of a menu created, with the versions and the links it arrived with
     *
     * @param ArrivedMenuInterface $arrived
     * @return string
     */
    private function menuLine(ArrivedMenuInterface $arrived): string
    {
        return (string)__(
            '“%1” (%2): %3 versions, %4 links',
            $this->printable->of($arrived->getMenu()->getName()),
            $this->printable->of($arrived->getMenu()->getCode()),
            $arrived->getVersions(),
            $arrived->getLinks()
        );
    }

    /**
     * The line of a missing link: kept as an address, or left out
     *
     * @param MissingLinkInterface $link
     * @param bool $keep
     * @return string
     */
    private function linkLine(MissingLinkInterface $link, bool $keep): string
    {
        $places = $this->printable->of(implode(self::PLACES_JOINT, $link->getUsedIn()));
        $label = $this->printable->of($link->getLabel());
        if ($keep && $link->getAddress() !== '') {
            return (string)__(
                '%1 is kept as the address %2 (%3).',
                $label,
                $this->printable->of($link->getAddress()),
                $places
            );
        }

        return (string)__('%1 is left out (%2).', $label, $places);
    }
}
