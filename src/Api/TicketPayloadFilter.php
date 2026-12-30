<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Api;

final class TicketPayloadFilter
{
    public static function forRole(string $role, array $payload): array
    {
        $normalizedRole = strtolower(trim($role));

        if (!in_array($normalizedRole, ['technician', 'admin'], true)) {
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

    public static function listResponse(array $items, int $limit, int $offset, int $total): array
    {
        return [
            'items' => $items,
            'limit' => $limit,
            'offset' => $offset,
            'total' => $total,
        ];
    }
}
