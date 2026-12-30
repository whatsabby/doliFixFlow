<?php

declare(strict_types=1);

namespace Letsfix\Tickets\MigrationCore;

final class ExportNormalizer
{
    public static function normalize(array $record): array
    {
        $sourceSystem = trim((string) ($record['source_system'] ?? ''));
        $sourceEntity = trim((string) ($record['entity'] ?? $record['source_entity'] ?? ''));
        $sourceId = trim((string) ($record['source_id'] ?? ''));

        if ($sourceSystem === '' || $sourceEntity === '' || $sourceId === '') {
            throw new MigrationCoreException('Missing source identity');
        }

        $payload = $record['payload'] ?? [];
        if (!is_array($payload)) {
            throw new MigrationCoreException('Export payload must be an array');
        }

        return [
            'source_system' => $sourceSystem,
            'source_entity' => $sourceEntity,
            'source_id' => $sourceId,
            'created_at' => $record['created_at'] ?? null,
            'payload' => $payload,
            'normalized_at' => '2026-12-30T00:00:00+00:00',
        ];
    }

    public static function normalizeCatalog(string $domain, array $entries): array
    {
        $normalized = [];

        foreach ($entries as $entry) {
            if (!is_array($entry)
                || !isset($entry['source_code'])
                || trim((string) $entry['source_code']) === '') {
                throw new MigrationCoreException('Missing catalog code in domain: ' . $domain);
            }

            $code = trim((string) $entry['source_code']);
            if (isset($normalized[$code])) {
                throw new MigrationCoreException('Duplicate catalog code: ' . $code);
            }

            $normalized[$code] = $entry;
        }

        return $normalized;
    }

    public static function normalizeThreadType(string $sourceType): string
    {
        $normalized = strtolower(trim($sourceType));

        return match ($normalized) {
            'reply', 'public', 'public_reply' => 'public',
            'note', 'internal', 'internal_note' => 'internal',
            default => throw new MigrationCoreException('Unknown thread type: ' . $sourceType),
        };
    }
}
