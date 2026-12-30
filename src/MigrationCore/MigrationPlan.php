<?php

declare(strict_types=1);

namespace Letsfix\Tickets\MigrationCore;

final class MigrationPlan
{
    private array $records;
    private array $persisted = [];
    private int $offset = 0;

    private function __construct(array $records)
    {
        $this->records = $records;
    }

    public static function fromRecords(array $records): self
    {
        $seen = [];

        foreach ($records as $record) {
            $key = implode('\0', [
                $record['source_system'] ?? '',
                $record['source_entity'] ?? '',
                $record['source_id'] ?? '',
            ]);

            if (isset($seen[$key])) {
                if ($seen[$key] !== $record) {
                    throw new MigrationCoreException('Conflicting duplicate source identity');
                }
                continue;
            }

            $seen[$key] = $record;
        }

        return new self(array_values($seen));
    }

    public function resume(int $offset): self
    {
        if ($offset < 0 || $offset > count($this->records)) {
            throw new MigrationCoreException('Invalid resume offset');
        }

        $copy = new self(array_slice($this->records, $offset));
        $copy->persisted = $this->persisted;
        $copy->offset = $offset;
        return $copy;
    }

    public function execute(bool $dryRun): array
    {
        $create = 0;
        $skip = 0;

        foreach ($this->records as $record) {
            $key = implode('\0', [
                $record['source_system'],
                $record['source_entity'],
                $record['source_id'],
            ]);

            if ($dryRun) {
                $create++;
                continue;
            }

            if (isset($this->persisted[$key])) {
                $skip++;
            } else {
                $this->persisted[$key] = true;
                $create++;
            }
        }

        return [
            'preview_count' => count($this->records),
            'persisted_count' => $dryRun ? 0 : $create,
            'actions' => [
                'create' => $create,
                'update' => 0,
                'skip' => $skip,
                'fail' => 0,
            ],
        ];
    }
}
