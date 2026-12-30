<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Rest;

interface IdempotencyStoreInterface
{
    public function find(string $key): ?array;

    public function save(string $key, array $entry): void;
}
