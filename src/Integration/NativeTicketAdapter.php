<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Integration;

use Letsfix\Tickets\Mapping\MappingException;
use Letsfix\Tickets\Mapping\SourceIdentityRegistry;

final class NativeTicketAdapter
{
    private array $tickets = [];

    private SourceIdentityRegistry $identityRegistry;

    private function __construct()
    {
        $this->identityRegistry = new SourceIdentityRegistry();
    }

    public static function create(): self
    {
        return new self();
    }

    public function createTicket(array $ticket): array
    {
        if (!isset($ticket['ref']) || trim((string) $ticket['ref']) === '') {
            throw new NativeTicketIntegrationException('Native Ticket reference is required.');
        }

        if (!isset($ticket['subject']) || trim((string) $ticket['subject']) === '') {
            throw new NativeTicketIntegrationException('Native Ticket subject is required.');
        }

        $this->tickets[$ticket['ref']] = $ticket;
        return $ticket;
    }

    public function nativeStatus(string $statusCode): int
    {
        $mapping = [
            'new' => 0,
            'assigned' => 2,
            'in_progress' => 3,
            'waiting_customer' => 5,
            'waiting_internal' => 7,
            'closed' => 8,
            'canceled' => 9,
        ];

        if (!isset($mapping[$statusCode])) {
            throw new NativeTicketIntegrationException('No native Ticket status mapping for: ' . $statusCode);
        }

        return $mapping[$statusCode];
    }

    public function mapIdentity(string $entityType, string $sourceSystem, string $sourceId): array
    {
        if (trim($entityType) === '' || trim($sourceSystem) === '' || trim($sourceId) === '') {
            throw new NativeTicketIntegrationException('Missing source identity mapping');
        }

        if (!in_array($entityType, ['customer', 'agent'], true)) {
            throw new NativeTicketIntegrationException('Unsupported source identity entity type: ' . $entityType);
        }

        $mapping = $this->identityRegistry->resolve($sourceSystem, $entityType, $sourceId);
        if ($mapping === null) {
            throw new NativeTicketIntegrationException('No native target mapping for ' . $entityType);
        }

        return ['type' => $mapping['target_type'], 'target_id' => $mapping['target_id']];
    }

    public function registerIdentityMapping(
        string $entityType,
        string $sourceSystem,
        string $sourceId,
        string $targetType,
        int $targetId
    ): array {
        $expectedTargetType = [
            'customer' => 'thirdparty',
            'agent' => 'dolibarr_user',
        ][$entityType] ?? null;

        if ($expectedTargetType === null) {
            throw new NativeTicketIntegrationException('Unsupported source identity entity type: ' . $entityType);
        }
        if ($targetType !== $expectedTargetType || $targetId < 1) {
            throw new NativeTicketIntegrationException('Invalid native target mapping for ' . $entityType);
        }

        try {
            $mapping = $this->identityRegistry->register(
                $sourceSystem,
                $entityType,
                $sourceId,
                $targetType,
                $targetId
            );
        } catch (MappingException $exception) {
            throw new NativeTicketIntegrationException($exception->getMessage(), 0, $exception);
        }

        return ['type' => $mapping['target_type'], 'target_id' => $mapping['target_id']];
    }

    public function attachDocument(
        string $ticketRef,
        string $fileName,
        string $mimeType
    ): array {
        if (trim($ticketRef) === '' || trim($fileName) === '' || trim($mimeType) === '') {
            throw new NativeTicketIntegrationException('Document attachment identity is incomplete.');
        }

        return [
            'storage' => 'native_document',
            'owner_type' => 'ticket',
            'owner_ref' => $ticketRef,
            'file_name' => $fileName,
            'mime_type' => $mimeType,
        ];
    }
}
