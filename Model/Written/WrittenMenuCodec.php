<?php
/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

declare(strict_types=1);

namespace Hryvinskyi\MegaMenu\Model\Written;

use Hryvinskyi\MegaMenuApi\Api\Exception\InvalidDesignException;
use Hryvinskyi\MegaMenu\Model\Written\Document\DocumentReader;
use Hryvinskyi\MegaMenu\Model\Written\Document\DocumentWriter;
use Hryvinskyi\MegaMenuApi\Api\Data\Written\WrittenMenuInterface;

/**
 * Turns a written menu with its head into the stored document and back
 *
 * The document is the module's own format: this is its only reader and its only writer. It is JSON whose member `v`
 * is the version of the format; a document of another version is refused rather than read wrongly.
 */
class WrittenMenuCodec
{
    private const JSON_FLAGS = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR;
    private const MAX_DEPTH = 64;

    /**
     * @param DocumentWriter $writer
     * @param DocumentReader $reader
     */
    public function __construct(
        private readonly DocumentWriter $writer,
        private readonly DocumentReader $reader
    ) {
    }

    /**
     * The stored document of a written menu
     *
     * @param WrittenMenuInterface $menu
     * @return string
     * @throws \JsonException When a text of the menu cannot be encoded
     */
    public function encode(WrittenMenuInterface $menu): string
    {
        return json_encode($this->writer->menu($menu), self::JSON_FLAGS, self::MAX_DEPTH);
    }

    /**
     * The written menu a stored document holds
     *
     * @param string $document
     * @return WrittenMenuInterface
     * @throws \JsonException When the document is not JSON
     * @throws \UnexpectedValueException When it is not a written menu of the version this module writes
     * @throws InvalidDesignException When its Design is not one
     */
    public function decode(string $document): WrittenMenuInterface
    {
        $decoded = json_decode($document, true, self::MAX_DEPTH, JSON_THROW_ON_ERROR);
        if (!is_array($decoded) || ($decoded['v'] ?? null) !== DocumentWriter::VERSION) {
            throw new \UnexpectedValueException('The stored document is not a written menu of this version.');
        }

        return $this->reader->menu($decoded);
    }
}
