<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Staging;

final class StagingMigration
{
    private array $imported = [];

    public function dryRun(array $records): array
    {
        foreach ($records as $record) {
            $this->assertIdentity($record);
        }

        return [
            'preview_count' => count($records),
            'persisted_count' => 0,
        ];
    }

    public function run(array $records): array
    {
        $persisted = 0;
        $dedupe = 0;

        foreach ($records as $record) {
            $this->assertIdentity($record);
            $identity = $this->identity($record);

            if (isset($this->imported[$identity])) {
                $dedupe++;
                continue;
            }

            $this->imported[$identity] = true;
            $persisted++;
        }

        return [
            'preview_count' => count($records),
            'persisted_count' => $persisted,
            'dedupe_count' => $dedupe,
        ];
    }

    public function resume(array $records, int $offset): array
    {
        if ($offset < 0 || $offset > count($records)) {
            throw new StagingException('Invalid resume offset');
        }

        return $this->run(array_slice($records, $offset));
    }

    private function assertIdentity(array $record): void
    {
        if (!isset($record['source_system'])
            || !is_string($record['source_system'])
            || trim($record['source_system']) === ''
            || !isset($record['source_id'])
            || !is_scalar($record['source_id'])
            || trim((string) $record['source_id']) === '') {
            throw new StagingException('Missing source identity');
        }
    }

    private function identity(array $record): string
    {
        return trim($record['source_system']) . '\0' . trim((string) $record['source_id']);
    }
}
