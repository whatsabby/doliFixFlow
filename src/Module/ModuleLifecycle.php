<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Module;

final class ModuleLifecycle
{
    private string $state = 'inactive';

    public function activate(bool $ticketModuleEnabled): bool
    {
        if (!$ticketModuleEnabled) {
            throw new ModuleLifecycleException(
                'Native Dolibarr Ticket module must be enabled before activation.'
            );
        }

        if ($this->state === 'active') {
            return false;
        }

        $this->state = 'active';
        return true;
    }

    public function deactivate(): bool
    {
        if ($this->state === 'inactive') {
            return false;
        }

        $this->state = 'inactive';
        return true;
    }

    public function state(): string
    {
        return $this->state;
    }
}
