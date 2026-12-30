<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Security;

final class PermissionMatrix
{
    private array $permissions;

    private function __construct(array $permissions)
    {
        $this->permissions = $permissions;
    }

    public static function create(): self
    {
        return new self([
            'customer' => [
                'ticket.read.own',
                'ticket.create',
                'ticket.reply',
                'ticket.attach',
            ],
            'technician' => [
                'ticket.read',
                'ticket.update',
                'ticket.reply',
                'ticket.attach',
                'ticket.internal_note',
            ],
            'admin' => [
                'ticket.read',
                'ticket.create',
                'ticket.update',
                'ticket.reply',
                'ticket.attach',
                'ticket.internal_note',
                'ticket.assign',
                'migration.run',
                'module.admin',
            ],
            'integration' => [
                'ticket.read',
                'ticket.create',
                'ticket.update',
            ],
        ]);
    }

    public function can(string $role, string $permission): bool
    {
        $normalizedRole = strtolower(trim($role));
        $normalizedPermission = strtolower(trim($permission));

        if ($normalizedRole === '' || $normalizedPermission === '') {
            return false;
        }

        return isset($this->permissions[$normalizedRole])
            && in_array($normalizedPermission, $this->permissions[$normalizedRole], true);
    }

    public function assertCan(string $role, string $permission): void
    {
        if (!$this->can($role, $permission)) {
            throw new SecurityPolicyException('403 Forbidden: ' . trim($permission));
        }
    }

    public function forRole(string $role): array
    {
        $normalizedRole = strtolower(trim($role));
        return $this->permissions[$normalizedRole] ?? [];
    }
}
