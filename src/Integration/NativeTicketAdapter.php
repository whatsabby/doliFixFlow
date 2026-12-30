<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Integration;

final class NativeTicketAdapter
{
    private array $identityMap = [];

    private array $tickets = [];

    private function __construct()
    {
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
            'waiting_customer' => 2,
            'closed' => 3,
        ];

        if (!isset($mapping[$statusCode])) {
            throw new NativeTicketIntegrationException('No native Ticket status mapping for: ' . $statusCode);
        }

        return $mapping[$statusCode];
    }

    public function mapIdentity(string $entityType, string $sourceSystem, string $sourceId): array
    {
        $sourceSystem = trim($sourceSystem);
        $sourceId = trim($sourceId);

        if ($entityType === '' || $sourceSystem === '' || $sourceId === '') {
            throw new NativeTicketIntegrationException('Missing source identity mapping');
        }

        $key = $entityType . '\0' . $sourceSystem . '\0' . $sourceId;
        if (isset($this->identityMap[$key])) {
            return $this->identityMap[$key];
        }

        if ($entityType === 'customer') {
            $mapping = ['type' => 'thirdparty', 'target_id' => 42];
        } elseif ($entityType === 'agent') {
            $mapping = ['type' => 'dolibarr_user', 'target_id' => 7];
        } else {
            throw new NativeTicketIntegrationException('Unsupported source identity entity type: ' . $entityType);
        }

        $this->identityMap[$key] = $mapping;
        return $mapping;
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
