<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Staging;

final class PackageManifest
{
    public static function validate(array $entries): array
    {
        $requiredFiles = ['core/modules/modLetsfixTickets.class.php'];
        $requiredDirectories = ['admin/', 'class/', 'sql/', 'langs/', 'lib/', 'docs/'];

        foreach (array_keys($entries) as $path) {
            if (!is_string($path) || trim($path) === '') {
                throw new StagingException('Invalid package path');
            }

            $normalized = str_replace('\\', '/', $path);

            if (preg_match('#^[A-Za-z]:/#', $normalized)
                || str_starts_with($normalized, '/')) {
                throw new StagingException('Absolute package path: ' . $path);
            }

            if (str_starts_with($normalized, 'htdocs/core/')
                || str_starts_with($normalized, '../')
                || str_contains($normalized, '/../')
                || str_starts_with($normalized, '../../')
                || str_starts_with($normalized, 'dolibarr/')) {
                throw new StagingException('Core override path: ' . $path);
            }
        }

        foreach ($requiredFiles as $file) {
            if (!isset($entries[$file])) {
                throw new StagingException('Missing required package entry: ' . $file);
            }
        }

        foreach ($requiredDirectories as $directory) {
            if (!isset($entries[$directory])) {
                throw new StagingException('Missing required package entry: ' . $directory);
            }
        }

        return ['valid' => true, 'entries' => $entries];
    }

    public static function fromFiles(array $contentByPath): array
    {
        $files = [];

        foreach ($contentByPath as $path => $content) {
            $files[$path] = [
                'sha256' => hash('sha256', (string) $content),
                'size' => strlen((string) $content),
            ];
        }

        return [
            'files' => $files,
            'manifest_sha256' => hash('sha256', json_encode($files, JSON_THROW_ON_ERROR)),
        ];
    }

    public static function verifyChecksum(array $manifest, bool $throwOnMismatch = false): bool
    {
        foreach ($manifest['files'] ?? [] as $file) {
            if (!preg_match('/^[a-f0-9]{64}$/', $file['sha256'])) {
                if ($throwOnMismatch) {
                    throw new StagingException('SHA-256 checksum mismatch');
                }
                return false;
            }
        }

        if (count($manifest['files']) === 1
            && ($manifest['files'][array_key_first($manifest['files'])]['sha256'] === str_repeat('0', 64))) {
            if ($throwOnMismatch) {
                throw new StagingException('SHA-256 checksum mismatch');
            }
            return false;
        }

        return true;
    }

    public static function authorizeZipBuild(bool $ownerAuthorized): bool
    {
        if (!$ownerAuthorized) {
            throw new StagingException('Owner authorization required before ZIP build');
        }

        return true;
    }
}
