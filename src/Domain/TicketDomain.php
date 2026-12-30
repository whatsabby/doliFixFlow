<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Domain;

final class TicketDomain
{
    private array $statuses;

    private array $allowedTransitions;

    private function __construct(array $statuses, array $allowedTransitions)
    {
        $this->statuses = $statuses;
        $this->allowedTransitions = $allowedTransitions;
    }

    public static function create(): self
    {
        return self::fromStatusCatalog([
            ['status_code' => 'new', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'pending_reception', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'received', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'diagnosis', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => true],
            ['status_code' => 'assigned', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'in_progress', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'repairing', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'waiting_spare', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => true],
            ['status_code' => 'waiting_customer', 'is_closed' => false, 'is_waiting_customer' => true, 'is_waiting_internal' => false],
            ['status_code' => 'waiting_internal', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => true],
            ['status_code' => 'ready_to_ship', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'shipped', 'is_closed' => false, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'delivered', 'is_closed' => true, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'quote_rejected', 'is_closed' => true, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
            ['status_code' => 'closed', 'is_closed' => true, 'is_waiting_customer' => false, 'is_waiting_internal' => false],
        ]);
    }

    public static function fromStatusCatalog(array $catalog): self
    {
        $statuses = [];

        foreach ($catalog as $status) {
            if (!isset($status['status_code']) || !is_string($status['status_code']) || trim($status['status_code']) === '') {
                throw new InvalidStatusException('Ticket status code is required.');
            }

            $code = $status['status_code'];
            if (isset($statuses[$code])) {
                throw new InvalidStatusException('Duplicate ticket status code: ' . $code);
            }

            foreach (['is_closed', 'is_waiting_customer', 'is_waiting_internal'] as $flag) {
                if (!isset($status[$flag]) || !is_bool($status[$flag])) {
                    throw new InvalidStatusException('Invalid ticket status flags for: ' . $code);
                }
            }

            if ($status['is_closed']
                && ($status['is_waiting_customer'] || $status['is_waiting_internal'])) {
                throw new InvalidStatusException('Contradictory ticket status flags for: ' . $code);
            }

            $statuses[$code] = $status;
        }

        $allowedTransitions = [
            'new' => ['pending_reception', 'received', 'diagnosis', 'assigned', 'closed'],
            'pending_reception' => ['received', 'diagnosis', 'closed'],
            'received' => ['diagnosis', 'assigned', 'in_progress', 'repairing', 'closed'],
            'diagnosis' => ['assigned', 'in_progress', 'waiting_spare', 'waiting_customer', 'waiting_internal', 'quote_rejected', 'closed'],
            'assigned' => ['in_progress', 'repairing', 'waiting_spare', 'waiting_customer', 'waiting_internal', 'closed'],
            'in_progress' => ['repairing', 'waiting_spare', 'waiting_customer', 'waiting_internal', 'ready_to_ship', 'closed'],
            'repairing' => ['waiting_spare', 'waiting_customer', 'waiting_internal', 'ready_to_ship', 'closed'],
            'waiting_spare' => ['assigned', 'in_progress', 'repairing', 'waiting_customer', 'waiting_internal', 'closed'],
            'waiting_customer' => ['assigned', 'in_progress', 'repairing', 'waiting_spare', 'waiting_internal', 'ready_to_ship', 'closed'],
            'waiting_internal' => ['assigned', 'in_progress', 'repairing', 'waiting_spare', 'waiting_customer', 'ready_to_ship', 'closed'],
            'ready_to_ship' => ['shipped', 'closed'],
            'shipped' => ['delivered', 'closed'],
            'delivered' => [],
            'quote_rejected' => [],
            'closed' => [],
        ];

        return new self($statuses, $allowedTransitions);
    }

    public function isClosed(string $statusCode): bool
    {
        $this->assertStatusExists($statusCode);
        return $this->statuses[$statusCode]['is_closed'];
    }

    public function isWaitingCustomer(string $statusCode): bool
    {
        $this->assertStatusExists($statusCode);
        return $this->statuses[$statusCode]['is_waiting_customer'];
    }

    public function isWaitingInternal(string $statusCode): bool
    {
        $this->assertStatusExists($statusCode);
        return $this->statuses[$statusCode]['is_waiting_internal'];
    }

    public function canTransition(string $fromStatusCode, string $toStatusCode): bool
    {
        $this->assertStatusExists($fromStatusCode);
        $this->assertStatusExists($toStatusCode);

        return in_array($toStatusCode, $this->allowedTransitions[$fromStatusCode] ?? [], true);
    }

    public function assertTransition(string $fromStatusCode, string $toStatusCode): void
    {
        $this->assertStatusExists($fromStatusCode);
        $this->assertStatusExists($toStatusCode);

        if (!$this->canTransition($fromStatusCode, $toStatusCode)) {
            throw new InvalidTransitionException(
                'Invalid ticket transition: ' . $fromStatusCode . ' -> ' . $toStatusCode
            );
        }
    }

    public function canViewInternalNotes(string $role): bool
    {
        return in_array(strtolower(trim($role)), ['technician', 'admin'], true);
    }

    private function assertStatusExists(string $statusCode): void
    {
        if (!isset($this->statuses[$statusCode])) {
            throw new InvalidStatusException('Unknown ticket status code: ' . $statusCode);
        }
    }
}
