<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Mapping;

final class ThreadType
{
    public static function normalize(string $sourceType): string
    {
        $normalized = strtolower(trim($sourceType));

        return match ($normalized) {
            'reply', 'public', 'public_reply' => 'public',
            'note', 'internal', 'internal_note' => 'internal',
            default => throw new MappingException('Unknown thread type: ' . $sourceType),
        };
    }

    public static function isInternal(string $sourceType): bool
    {
        return self::normalize($sourceType) === 'internal';
    }
}
