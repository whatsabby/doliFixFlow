<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Rest;

final class RestApiContract
{
    private function __construct(
        private readonly string $moduleSlug,
        private readonly IdempotencyStoreInterface $store
    ) {
    }

    public static function create(
        string $moduleSlug,
        IdempotencyStoreInterface $store
    ): self {
        if (!preg_match('/^[a-z][a-z0-9]*$/', $moduleSlug)) {
            throw new RestValidationException('400 Invalid request: invalid module slug');
        }

        return new self($moduleSlug, $store);
    }

    public function executeWrite(
        string $method,
        string $route,
        string $role,
        string $idempotencyKey,
        array $payload,
        callable $operation
    ): array {
        $role = strtolower(trim($role));
        $idempotencyKey = trim($idempotencyKey);

        if ($idempotencyKey === '') {
            throw new RestValidationException('400 Invalid request: idempotency_key is required');
        }

        if (!in_array($role, ['integration', 'technician', 'admin'], true)) {
            throw new RestConflictException('403 Forbidden');
        }

        $operationKey = strtoupper(trim($method)) . ' ' . trim($route);
        $payloadHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
        $entry = $this->store->find($idempotencyKey);

        if ($entry !== null) {
            if (($entry['operation'] ?? '') !== $operationKey) {
                throw new RestConflictException('409 Conflict: idempotency key reused across routes');
            }

            if (($entry['payload_hash'] ?? '') !== $payloadHash) {
                throw new RestConflictException('409 Conflict: idempotency key reused with different payload');
            }

            return $entry['response'];
        }

        $response = $operation();
        if (!is_array($response)) {
            throw new RestValidationException('400 Invalid request: write callback must return an array');
        }

        $this->store->save($idempotencyKey, [
            'operation' => $operationKey,
            'payload_hash' => $payloadHash,
            'response' => $response,
        ]);

        return $response;
    }

    public function pagination(int $limit, int $offset): array
    {
        if ($limit < 1 || $offset < 0) {
            throw new RestValidationException('400 Invalid request: pagination values are invalid');
        }

        return ['limit' => $limit, 'offset' => $offset];
    }
}
