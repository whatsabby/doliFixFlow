<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Database;

final class MappingRecord
{
    public function __construct(
        public readonly string $sourceSystem,
        public readonly string $sourceEntity,
        public readonly string $sourceId,
        public readonly string $targetType,
        public readonly int $targetId,
        public array $extrafields = []
    ) {
        if (trim($sourceSystem) === ''
            || trim($sourceEntity) === ''
            || trim($sourceId) === ''
            || trim($targetType) === ''
            || $targetId < 1) {
            throw new DatabaseContractException('Invalid source or target identity');
        }
    }
}
