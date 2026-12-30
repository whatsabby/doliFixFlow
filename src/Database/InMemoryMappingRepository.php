<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Database;

final class InMemoryMappingRepository
{
    private array $committed = [];
    private array $staged = [];
    private bool $inTransaction = false;

    public function begin(): void
    {
        $this->staged = $this->committed;
        $this->inTransaction = true;
    }

    public function commit(): void
    {
        $this->committed = $this->staged;
        $this->staged = [];
        $this->inTransaction = false;
    }

    public function rollback(): void
    {
        $this->staged = [];
        $this->inTransaction = false;
    }

    public function create(MappingRecord $record): void
    {
        $key = $this->key($record);
        $records = $this->inTransaction ? $this->staged : $this->committed;

        if (isset($records[$key])) {
            throw new DatabaseContractException('Duplicate source identity');
        }

        if ($this->inTransaction) {
            $this->staged[$key] = $record;
        } else {
            $this->committed[$key] = $record;
        }
    }

    public function fetchBySource(
        string $sourceSystem,
        string $sourceEntity,
        string $sourceId
    ): ?MappingRecord {
        if (trim($sourceSystem) === '' || trim($sourceEntity) === '' || trim($sourceId) === '') {
            throw new DatabaseContractException('Invalid source identity');
        }

        $key = implode('\0', [$sourceSystem, $sourceEntity, $sourceId]);
        $records = $this->inTransaction ? $this->staged : $this->committed;

        return $records[$key] ?? null;
    }

    public function updateExtrafields(
        string $sourceSystem,
        string $sourceEntity,
        string $sourceId,
        array $extrafields
    ): void {
        $record = $this->fetchBySource($sourceSystem, $sourceEntity, $sourceId);
        if ($record === null) {
            throw new DatabaseContractException('Mapping record not found');
        }

        $updated = new MappingRecord(
            $record->sourceSystem,
            $record->sourceEntity,
            $record->sourceId,
            $record->targetType,
            $record->targetId,
            $extrafields
        );

        if ($this->inTransaction) {
            $this->staged[$this->key($record)] = $updated;
        } else {
            $this->committed[$this->key($record)] = $updated;
        }
    }

    private function key(MappingRecord $record): string
    {
        return implode('\0', [
            $record->sourceSystem,
            $record->sourceEntity,
            $record->sourceId,
        ]);
    }
}
