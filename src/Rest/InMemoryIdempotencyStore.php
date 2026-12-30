<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Rest;

final class InMemoryIdempotencyStore implements IdempotencyStoreInterface
{
    private array $entries = [];

    public function find(string $key): ?array
    {
        return $this->entries[$key] ?? null;
    }

    public function save(string $key, array $entry): void
    {
        $this->entries[$key] = $entry;
    }
}
