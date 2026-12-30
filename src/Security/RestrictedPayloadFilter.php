<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Security;

final class RestrictedPayloadFilter
{
    private const CUSTOMER_RESTRICTED_FIELDS = [
        'internal_notes',
        'ip_address',
        'auth_code',
        'misc',
        'prev_assignee',
        'live_agents',
    ];

    public static function forRole(string $role, array $payload): array
    {
        $normalizedRole = strtolower(trim($role));

        if (!in_array($normalizedRole, ['technician', 'admin'], true)) {
            foreach (self::CUSTOMER_RESTRICTED_FIELDS as $field) {
                unset($payload[$field]);
            }

            if (isset($payload['threads']) && is_array($payload['threads'])) {
                $payload['threads'] = array_values(array_filter(
                    $payload['threads'],
                    static function (array $thread): bool {
                        if (isset($thread['is_internal']) && $thread['is_internal'] === true) {
                            return false;
                        }
                        if (isset($thread['visibility']) && strtolower((string) $thread['visibility']) === 'internal') {
                            return false;
                        }
                        return true;
                    }
                ));
            }
        }

        return $payload;
    }

    public static function listFilters(): array
    {
        return ['all', 'unresolved', 'unassigned', 'mine', 'closed'];
    }
}
