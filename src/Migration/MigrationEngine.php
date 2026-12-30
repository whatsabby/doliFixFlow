<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Migration;

final class MigrationEngine
{
    private array $importedIds = [];

    public function __construct(private readonly mixed $persist)
    {
    }

    public function migrate(array $records, bool $dryRun): array
    {
        $previewCount = 0;
        $persistedCount = 0;

        foreach ($records as $record) {
            $this->assertIdentity($record);
            $identity = $this->identityFor($record);
            $previewCount++;

            if ($dryRun) {
                continue;
            }

            if (isset($this->importedIds[$identity])) {
                continue;
            }

            $targetId = ($this->persist)($record);
            if (!is_int($targetId) || $targetId < 1) {
                throw new MigrationException('Migration persistence callback returned an invalid target ID.');
            }

            $this->importedIds[$identity] = $targetId;
            $persistedCount++;
        }

        return [
            'preview_count' => $previewCount,
            'persisted_count' => $persistedCount,
        ];
    }

    public function resume(array $records, int $resumeOffset): array
    {
        if ($resumeOffset < 0 || $resumeOffset > count($records)) {
            throw new MigrationException('Invalid resume offset');
        }

        return $this->migrate(array_slice($records, $resumeOffset), false);
    }

    private function assertIdentity(array $record): void
    {
        if (!isset($record['source_system'])
            || !is_string($record['source_system'])
            || trim($record['source_system']) === ''
            || !isset($record['source_id'])
            || !is_scalar($record['source_id'])
            || trim((string) $record['source_id']) === '') {
            throw new MigrationException('Missing migration identity: source_system/source_id');
        }
    }

    private function identityFor(array $record): string
    {
        return trim($record['source_system']) . '\0' . trim((string) $record['source_id']);
    }
}
