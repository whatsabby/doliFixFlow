<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Configuration\Configuration;
use Letsfix\Tickets\Configuration\InvalidConfigurationException;
use PHPUnit\Framework\TestCase;

final class ConfigurationTest extends TestCase
{
    public function testBrandProfileResolvesWithExplicitValues(): void
    {
        $configuration = Configuration::resolve([
            'lf.profile.id' => 'brand',
            'lf.module.slug' => 'letsfixtickets',
            'lf.api.base_prefix' => '/api/letsfixtickets',
            'lf.brand.enabled' => true,
            'lf.brand.company_name' => 'Letsfix',
        ]);

        self::assertSame('brand', $configuration['lf.profile.id']);
        self::assertSame('letsfixtickets', $configuration['lf.module.slug']);
        self::assertSame('/api/letsfixtickets', $configuration['lf.api.base_prefix']);
    }

    public function testGenericProfileDoesNotForceBrandFallback(): void
    {
        $configuration = Configuration::resolve([
            'lf.profile.id' => 'generic',
            'lf.module.slug' => 'ticketflow',
            'lf.api.base_prefix' => '/api/ticketflow',
            'lf.brand.enabled' => false,
            'lf.brand.company_name' => 'Organization',
        ]);

        self::assertSame('generic', $configuration['lf.profile.id']);
        self::assertFalse($configuration['lf.brand.enabled']);
        self::assertSame('Organization', $configuration['lf.brand.company_name']);
    }

    public function testMissingRequiredKeyFailsClearly(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Missing required configuration key: lf.module.slug');

        Configuration::resolve([
            'lf.profile.id' => 'brand',
            'lf.api.base_prefix' => '/api/letsfixtickets',
        ]);
    }

    public function testInvalidProfileFailsClearly(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Invalid configuration value for lf.profile.id');

        Configuration::resolve([
            'lf.profile.id' => 'unknown',
            'lf.module.slug' => 'letsfixtickets',
            'lf.api.base_prefix' => '/api/letsfixtickets',
        ]);
    }

    public function testInvalidBooleanTypeFailsClearly(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('Invalid configuration type for lf.brand.enabled: expected bool');

        Configuration::resolve([
            'lf.profile.id' => 'brand',
            'lf.module.slug' => 'letsfixtickets',
            'lf.api.base_prefix' => '/api/letsfixtickets',
            'lf.brand.enabled' => 'true',
        ]);
    }

    public function testOptionalMissingKeysUseDeterministicDefaults(): void
    {
        $configuration = Configuration::resolve([
            'lf.profile.id' => 'brand',
            'lf.module.slug' => 'letsfixtickets',
            'lf.api.base_prefix' => '/api/letsfixtickets',
        ]);

        self::assertTrue($configuration['lf.brand.enabled']);
        self::assertSame('Letsfix', $configuration['lf.brand.company_name']);
    }

    public function testRepeatedResolutionIsDeterministic(): void
    {
        $values = [
            'lf.profile.id' => 'generic',
            'lf.module.slug' => 'ticketflow',
            'lf.api.base_prefix' => '/api/ticketflow',
            'lf.brand.enabled' => false,
            'lf.brand.company_name' => 'Organization',
        ];

        self::assertSame(Configuration::resolve($values), Configuration::resolve($values));
    }

    public function testCoreSourceContainsNoOwnedBrandLiterals(): void
    {
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator(dirname(__DIR__) . '/src')
        );

        $violations = [];
        foreach ($files as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            if ($source === false) {
                continue;
            }

            foreach (['Letsfix Tickets', 'letsfixtickets', '/api/letsfixtickets'] as $literal) {
                if (str_contains($source, $literal)) {
                    $violations[] = $file->getFilename() . ':' . $literal;
                }
            }
        }

        self::assertSame([], $violations);
    }
}
