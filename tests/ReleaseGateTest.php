<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Tests;

use Letsfix\Tickets\Release\ReleaseGate;
use PHPUnit\Framework\TestCase;

final class ReleaseGateTest extends TestCase
{
    public function testCompleteGreenReleaseProducesGo(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 0,
            'critical_security_failures' => 0,
            'load_threshold_passed' => true,
            'checklist_complete' => true,
            'rollback_owner_assigned' => true,
        ]);

        self::assertSame('GO', $decision['outcome']);
        self::assertSame([], $decision['blockers']);
    }

    public function testCriticalRegressionFailureProducesNoGo(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 1,
            'critical_security_failures' => 0,
            'load_threshold_passed' => true,
            'checklist_complete' => true,
            'rollback_owner_assigned' => true,
        ]);

        self::assertSame('NO_GO', $decision['outcome']);
        self::assertContains('Critical regression failures are unresolved.', $decision['blockers']);
    }

    public function testCriticalSecurityFailureProducesNoGo(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 0,
            'critical_security_failures' => 1,
            'load_threshold_passed' => true,
            'checklist_complete' => true,
            'rollback_owner_assigned' => true,
        ]);

        self::assertSame('NO_GO', $decision['outcome']);
        self::assertContains('Critical security failures are unresolved.', $decision['blockers']);
    }

    public function testFailedLoadThresholdProducesNoGo(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 0,
            'critical_security_failures' => 0,
            'load_threshold_passed' => false,
            'checklist_complete' => true,
            'rollback_owner_assigned' => true,
        ]);

        self::assertContains('Approved load thresholds were not met.', $decision['blockers']);
    }

    public function testIncompleteChecklistProducesNoGo(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 0,
            'critical_security_failures' => 0,
            'load_threshold_passed' => true,
            'checklist_complete' => false,
            'rollback_owner_assigned' => true,
        ]);

        self::assertContains('Release checklist is incomplete.', $decision['blockers']);
    }

    public function testMissingRollbackOwnerProducesNoGo(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 0,
            'critical_security_failures' => 0,
            'load_threshold_passed' => true,
            'checklist_complete' => true,
            'rollback_owner_assigned' => false,
        ]);

        self::assertContains('Rollback ownership is not assigned.', $decision['blockers']);
    }

    public function testMultipleBlockersAreReportedTogether(): void
    {
        $decision = ReleaseGate::evaluate([
            'critical_regression_failures' => 2,
            'critical_security_failures' => 1,
            'load_threshold_passed' => false,
            'checklist_complete' => false,
            'rollback_owner_assigned' => false,
        ]);

        self::assertSame('NO_GO', $decision['outcome']);
        self::assertCount(5, $decision['blockers']);
    }
}
