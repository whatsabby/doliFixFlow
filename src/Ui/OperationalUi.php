<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Ui;

final class OperationalUi
{
    private array $permissions = [
        'customer' => ['ticket.read.own', 'ticket.create', 'ticket.reply', 'ticket.attach'],
        'technician' => ['ticket.read', 'ticket.update', 'ticket.reply', 'ticket.attach', 'ticket.internal_note'],
        'admin' => ['ticket.read', 'ticket.create', 'ticket.update', 'ticket.reply', 'ticket.attach', 'ticket.internal_note', 'ticket.assign', 'migration.run', 'module.admin'],
        'integration' => ['ticket.read', 'ticket.create', 'ticket.update'],
    ];

    private array $setup = [];

    private function __construct()
    {
    }

    public static function create(): self
    {
        return new self();
    }

    public function saveSetup(array $values): array
    {
        foreach (['lf.profile.id', 'lf.module.slug', 'lf.api.base_prefix'] as $required) {
            if (!isset($values[$required]) || !is_string($values[$required]) || trim($values[$required]) === '') {
                throw new UiConfigurationException('Missing setup value: ' . $required);
            }
        }

        if (!preg_match('/^[a-z][a-z0-9]*$/', $values['lf.module.slug'])) {
            throw new UiConfigurationException('Invalid module slug');
        }

        if (!preg_match('#^/api/[a-z][a-z0-9]*$#', $values['lf.api.base_prefix'])) {
            throw new UiConfigurationException('Invalid API base prefix');
        }

        if (!in_array($values['lf.profile.id'], ['brand', 'generic'], true)) {
            throw new UiConfigurationException('Invalid profile id');
        }

        $this->setup = $values;
        ksort($this->setup);
        return $this->setup;
    }

    public function ticketDetail(string $role, array $ticket): array
    {
        $normalizedRole = strtolower(trim($role));

        if (!in_array($normalizedRole, ['technician', 'admin'], true)) {
            unset($ticket['internal_notes']);

            if (isset($ticket['threads']) && is_array($ticket['threads'])) {
                $ticket['threads'] = array_values(array_filter(
                    $ticket['threads'],
                    static fn (array $thread): bool => !($thread['is_internal'] ?? false)
                ));
            }
        }

        return $ticket;
    }

    public function can(string $role, string $permission): bool
    {
        $normalizedRole = strtolower(trim($role));
        return isset($this->permissions[$normalizedRole])
            && in_array($permission, $this->permissions[$normalizedRole], true);
    }

    public function assertCan(string $role, string $permission): void
    {
        if (!$this->can($role, $permission)) {
            throw new UiPermissionException('403 Forbidden: ' . $permission);
        }
    }

    public function listFilters(): array
    {
        return ['all', 'unresolved', 'unassigned', 'mine', 'closed'];
    }
}
