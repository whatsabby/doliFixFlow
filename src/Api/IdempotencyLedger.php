<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Api;

final class IdempotencyLedger
{
    private array $entries = [];

    public function __construct(private readonly int $ttlSeconds = 86400)
    {
    }

    public function execute(string $operation, string $idempotencyKey, array $payload, callable $write): array
    {
        return $this->executeAt($operation, $idempotencyKey, $payload, time(), $write);
    }

    public function executeAt(
        string $operation,
        string $idempotencyKey,
        array $payload,
        int $timestamp,
        callable $write
    ): array {
        $key = trim($idempotencyKey);
        if ($key === '') {
            throw new ApiContractException('400 Invalid request: idempotency_key is required');
        }

        $payloadHash = $this->hashPayload($payload);

        if (isset($this->entries[$key])) {
            $entry = $this->entries[$key];

            if ($entry['expires_at'] > $timestamp) {
                if ($entry['operation'] !== $operation) {
                    throw new ApiConflictException('409 Conflict: idempotency key reused across different operations');
                }

                if ($entry['payload_hash'] !== $payloadHash) {
                    throw new ApiConflictException('409 Conflict: idempotency key reused with different payload');
                }

                return $entry['result'];
            }

            unset($this->entries[$key]);
        }

        $result = $write();
        if (!is_array($result)) {
            throw new \UnexpectedValueException('Write callback must return an array result.');
        }

        $this->entries[$key] = [
            'operation' => $operation,
            'payload_hash' => $payloadHash,
            'result' => $result,
            'expires_at' => $timestamp + $this->ttlSeconds,
        ];

        return $result;
    }

    private function hashPayload(array $payload): string
    {
        $this->sortRecursive($payload);
        return hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));
    }

    private function sortRecursive(array &$value): void
    {
        ksort($value);

        foreach ($value as &$child) {
            if (is_array($child)) {
                $this->sortRecursive($child);
            }
        }
        unset($child);
    }
}
