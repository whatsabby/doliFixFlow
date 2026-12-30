<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Evidence\EvidenceContract;
use Letsfix\Tickets\Evidence\EvidenceException;
use PHPUnit\Framework\TestCase;

final class TddEvidenceContractTest extends TestCase
{
    public function testSpecEvidencePathUsesSpecNaming(): void
    {
        self::assertSame('TDD/evidence/spec_07', EvidenceContract::evidenceDirectory('spec_07'));
    }

    public function testEvidenceFilesAreRequired(): void
    {
        $evidence = EvidenceContract::forScope('spec_07');

        self::assertSame('TDD/evidence/spec_07/phpunit.log', $evidence['log']);
        self::assertSame('TDD/evidence/spec_07/phpunit.xml', $evidence['junit']);
    }

    public function testInvalidScopeIsRejected(): void
    {
        $this->expectException(EvidenceException::class);

        EvidenceContract::forScope('../spec_07');
    }

    public function testStatusDistinguishesUnitFromStagingEvidence(): void
    {
        $evidence = EvidenceContract::forScope('spec_07');

        self::assertSame('unit', $evidence['kind']);
        $evidence = EvidenceContract::forScope('spec_07', 'staging');
        self::assertSame('staging', $evidence['kind']);
    }

    public function testUnsupportedEvidenceKindIsRejected(): void
    {
        $this->expectException(EvidenceException::class);

        EvidenceContract::forScope('spec_07', 'production');
    }

    public function testDuplicateScopeRejectedByEvidenceDirectoryValidation(): void
    {
        $this->expectException(EvidenceException::class);

        EvidenceContract::evidenceDirectory('spec_07/../spec_07');
    }
}
