<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Mapping;

final class SourceIdentityRegistry
{
    private array $registrations = [];

    public function key(string $sourceSystem, string $sourceEntity, string $sourceId): string
    {
        $sourceSystem = trim($sourceSystem);
        $sourceEntity = trim($sourceEntity);
        $sourceId = trim($sourceId);

        if ($sourceSystem === '' || $sourceEntity === '' || $sourceId === '') {
            throw new MappingException('Missing source identity');
        }

        return implode('\0', [$sourceSystem, $sourceEntity, $sourceId]);
    }

    public function register(
        string $sourceSystem,
        string $sourceEntity,
        string $sourceId,
        string $targetType,
        int $targetId
    ): array {
        $key = $this->key($sourceSystem, $sourceEntity, $sourceId);

        if ($targetType === '' || $targetId < 1) {
            throw new MappingException('Invalid target identity mapping');
        }

        $mapping = ['target_type' => $targetType, 'target_id' => $targetId];

        if (isset($this->registrations[$key]) && $this->registrations[$key] !== $mapping) {
            throw new MappingException('Conflicting source identity mapping');
        }

        $this->registrations[$key] = $mapping;
        return $mapping;
    }

    public function resolve(string $sourceSystem, string $sourceEntity, string $sourceId): ?array
    {
        $key = $this->key($sourceSystem, $sourceEntity, $sourceId);
        return $this->registrations[$key] ?? null;
    }
}
