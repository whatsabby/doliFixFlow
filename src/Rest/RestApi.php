<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Rest;

final class RestApi
{
    private array $entries = [];

    private function __construct(private readonly string $moduleSlug)
    {
    }

    public static function create(string $moduleSlug): self
    {
        $moduleSlug = trim($moduleSlug);
        if (!preg_match('/^[a-z][a-z0-9]*$/', $moduleSlug)) {
            throw new RestValidationException('400 Invalid request: invalid module slug');
        }

        return new self($moduleSlug);
    }

    public function routes(): array
    {
        return [
            '/tickets',
            '/tickets/{id}',
            '/tickets/{id}/threads',
            '/statuses',
            '/import/supportcandy/dry-run',
        ];
    }

    public function path(string $route): string
    {
        return '/api/' . $this->moduleSlug . $route;
    }

    public function write(
        string $method,
        string $route,
        string $role,
        string $idempotencyKey,
        array $payload,
        callable $operation
    ): array {
        $method = strtoupper(trim($method));
        $role = strtolower(trim($role));

        if (!in_array($role, ['integration', 'admin'], true)) {
            throw new RestForbiddenException('403 Forbidden');
        }

        $idempotencyKey = trim($idempotencyKey);
        if ($idempotencyKey === '') {
            throw new RestValidationException('400 Invalid request: idempotency_key is required');
        }

        $hashPayload = $this->hashPayload($payload);
        $operationKey = $method . ' ' . $route;

        if (isset($this->entries[$idempotencyKey])) {
            $entry = $this->entries[$idempotencyKey];

            if ($entry['operation'] !== $operationKey) {
                throw new RestConflictException('409 Conflict: idempotency key reused across routes');
            }

            if ($entry['payload_hash'] !== $hashPayload) {
                throw new RestConflictException('409 Conflict: idempotency key reused with different payload');
            }

            return $entry['response'];
        }

        $response = $operation();
        if (!is_array($response)) {
            throw new RestValidationException('400 Invalid request: write callback must return an array');
        }

        $this->entries[$idempotencyKey] = [
            'operation' => $operationKey,
            'payload_hash' => $hashPayload,
            'response' => $response,
        ];

        return $response;
    }

    public function readPayload(string $role, array $payload): array
    {
        if (strtolower(trim($role)) === 'customer') {
            unset($payload['internal_notes']);

            if (isset($payload['threads']) && is_array($payload['threads'])) {
                $payload['threads'] = array_values(array_filter(
                    $payload['threads'],
                    static fn (array $thread): bool => !($thread['is_internal'] ?? false)
                ));
            }
        }

        return $payload;
    }

    public function listResponse(array $items, int $limit, int $offset, int $total): array
    {
        if ($limit < 1 || $offset < 0 || $total < 0) {
            throw new RestValidationException('400 Invalid request: pagination values are invalid');
        }

        return [
            'items' => $items,
            'limit' => $limit,
            'offset' => $offset,
            'total' => $total,
        ];
    }

    private function hashPayload(array $payload): string
    {
        ksort($payload);
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }
}
