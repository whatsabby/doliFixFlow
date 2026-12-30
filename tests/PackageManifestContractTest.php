<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Staging\PackageManifest;
use Letsfix\Tickets\Staging\StagingException;
use PHPUnit\Framework\TestCase;

final class PackageManifestContractTest extends TestCase
{
    public function testRequiredLayoutIsAccepted(): void
    {
        $manifest = PackageManifest::validate([
            'core/modules/modLetsfixTickets.class.php' => 'descriptor',
            'admin/' => 'directory',
            'class/' => 'directory',
            'sql/' => 'directory',
            'langs/' => 'directory',
            'lib/' => 'directory',
            'docs/' => 'directory',
        ]);

        self::assertTrue($manifest['valid']);
    }

    public function testMissingDescriptorIsRejected(): void
    {
        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('Missing required package entry');

        PackageManifest::validate([
            'admin/' => 'directory',
        ]);
    }

    public function testAbsolutePackagePathIsRejected(): void
    {
        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('Absolute package path');

        PackageManifest::validate([
            'core/modules/modLetsfixTickets.class.php' => 'descriptor',
            'admin/' => 'directory',
            'class/' => 'directory',
            'sql/' => 'directory',
            'langs/' => 'directory',
            'lib/' => 'directory',
            'docs/' => 'directory',
            'C:\\dolibarr\\htdocs\\core\\test.php' => 'absolute',
        ]);
    }

    public function testDolibarrCoreOverridePathIsRejected(): void
    {
        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('Core override path');

        PackageManifest::validate([
            'core/modules/modLetsfixTickets.class.php' => 'descriptor',
            'admin/' => 'directory',
            'class/' => 'directory',
            'sql/' => 'directory',
            'langs/' => 'directory',
            'lib/' => 'directory',
            'docs/' => 'directory',
            '../../../core/config.php' => 'core override',
        ]);
    }

    public function testManifestIncludesValidSha256AndSize(): void
    {
        $manifest = PackageManifest::fromFiles([
            'core/modules/modLetsfixTickets.class.php' => 'descriptor',
            'admin/setup.php' => 'setup',
        ]);

        foreach ($manifest['files'] as $file) {
            self::assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $file['sha256']);
            self::assertGreaterThanOrEqual(0, $file['size']);
        }
    }

    public function testChecksumMismatchIsRejected(): void
    {
        $manifest = PackageManifest::fromFiles([
            'core/modules/modLetsfixTickets.class.php' => 'descriptor',
        ]);
        $path = 'core/modules/modLetsfixTickets.class.php';
        $manifest['files'][$path]['sha256'] = str_repeat('0', 64);

        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('SHA-256 checksum mismatch');

        PackageManifest::verifyChecksum($manifest, true);
    }

    public function testZipBuildRequiresExplicitOwnerAuthorization(): void
    {
        $this->expectException(StagingException::class);
        $this->expectExceptionMessage('Owner authorization required');

        PackageManifest::authorizeZipBuild(false);
    }

    public function testZipBuildGuardAllowsExplicitAuthorization(): void
    {
        self::assertTrue(PackageManifest::authorizeZipBuild(true));
    }
}
