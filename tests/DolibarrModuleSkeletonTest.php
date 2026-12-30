<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Module\ModuleLifecycle;
use Letsfix\Tickets\Module\ModuleLifecycleException;
use Letsfix\Tickets\Module\ModuleMetadata;
use PHPUnit\Framework\TestCase;

final class DolibarrModuleSkeletonTest extends TestCase
{
    public function testDescriptorMetadataIsStableAndParameterized(): void
    {
        $metadata = ModuleMetadata::fromValues([
            'name' => 'LetsfixTickets',
            'module_number' => 100500,
            'version' => '0.6.0',
            'module_slug' => 'letsfixtickets',
            'rights_class' => 'letsfixtickets',
            'setup_page' => 'setup.php@letsfixtickets',
        ]);

        self::assertSame('LetsfixTickets', $metadata->name);
        self::assertSame(100500, $metadata->moduleNumber);
        self::assertSame('0.6.0', $metadata->version);
        self::assertSame('letsfixtickets', $metadata->moduleSlug);
        self::assertSame('setup.php@letsfixtickets', $metadata->setupPage);
    }

    public function testMissingTicketDependencyBlocksActivation(): void
    {
        $lifecycle = new ModuleLifecycle();

        $this->expectException(ModuleLifecycleException::class);
        $this->expectExceptionMessage('Native Dolibarr Ticket module must be enabled before activation.');

        $lifecycle->activate(false);
    }

    public function testRepeatedActivationIsIdempotent(): void
    {
        $lifecycle = new ModuleLifecycle();

        self::assertTrue($lifecycle->activate(true));
        self::assertFalse($lifecycle->activate(true));
        self::assertSame('active', $lifecycle->state());
    }

    public function testRepeatedDisableIsHarmless(): void
    {
        $lifecycle = new ModuleLifecycle();

        $lifecycle->activate(true);
        self::assertTrue($lifecycle->deactivate());
        self::assertFalse($lifecycle->deactivate());
        self::assertSame('inactive', $lifecycle->state());
    }

    public function testSetupPageMatchesModuleSlug(): void
    {
        $metadata = ModuleMetadata::fromValues([
            'name' => 'LetsfixTickets',
            'module_number' => 100500,
            'version' => '0.6.0',
            'module_slug' => 'letsfixtickets',
            'rights_class' => 'letsfixtickets',
            'setup_page' => 'setup.php@letsfixtickets',
        ]);

        self::assertSame('setup.php@letsfixtickets', $metadata->setupPage);
        self::assertStringEndsWith('@letsfixtickets', $metadata->setupPage);
    }

    public function testModuleDirectoryLayoutIsDocumentedAndConforming(): void
    {
        $moduleRoot = dirname(__DIR__) . '/htdocs/custom/letsfixtickets';

        foreach (['core/modules', 'admin', 'class', 'sql', 'langs', 'lib', 'docs'] as $relative) {
            self::assertDirectoryExists($moduleRoot . '/' . $relative);
        }

        self::assertFileExists($moduleRoot . '/core/modules/modLetsfixTickets.class.php');
    }
}
