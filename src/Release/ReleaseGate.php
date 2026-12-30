<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Release;

final class ReleaseGate
{
    public static function evaluate(array $checks): array
    {
        $blockers = [];

        if (($checks['critical_regression_failures'] ?? 0) > 0) {
            $blockers[] = 'Critical regression failures are unresolved.';
        }

        if (($checks['critical_security_failures'] ?? 0) > 0) {
            $blockers[] = 'Critical security failures are unresolved.';
        }

        if (($checks['load_threshold_passed'] ?? false) !== true) {
            $blockers[] = 'Approved load thresholds were not met.';
        }

        if (($checks['checklist_complete'] ?? false) !== true) {
            $blockers[] = 'Release checklist is incomplete.';
        }

        if (($checks['rollback_owner_assigned'] ?? false) !== true) {
            $blockers[] = 'Rollback ownership is not assigned.';
        }

        return [
            'outcome' => $blockers === [] ? 'GO' : 'NO_GO',
            'blockers' => $blockers,
        ];
    }
}
