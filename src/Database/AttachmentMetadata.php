<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Database;

final class AttachmentMetadata
{
    public function __construct(
        public readonly string $filename,
        public readonly string $mimeType,
        public readonly string $sourceLocator,
        public readonly int $size
    ) {
        if (trim($filename) === ''
            || str_contains(str_replace('\\', '/', $filename), '/')
            || str_contains($filename, '..')
            || trim($mimeType) === ''
            || $size < 0) {
            throw new DatabaseContractException('Invalid attachment metadata');
        }
    }
}
