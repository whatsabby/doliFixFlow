<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Evidence;

final class EvidenceContract
{
    public static function evidenceDirectory(string $scope): string
    {
        if (!preg_match('/^(?:spec_[0-9]+|F[0-9]+)$/', $scope)
            || str_contains($scope, '..')
            || str_contains($scope, '/')) {
            throw new EvidenceException('Invalid evidence scope');
        }

        $prefix = str_starts_with($scope, 'spec_') ? 'TDD/evidence/' : 'TDD/evidence/';
        return $prefix . $scope;
    }

    public static function forScope(string $scope, string $kind = 'unit'): array
    {
        if (!in_array($kind, ['unit', 'staging'], true)) {
            throw new EvidenceException('Unsupported evidence kind');
        }

        $directory = self::evidenceDirectory($scope);

        return [
            'directory' => $directory,
            'log' => $directory . '/phpunit.log',
            'junit' => $directory . '/phpunit.xml',
            'kind' => $kind,
        ];
    }
}
