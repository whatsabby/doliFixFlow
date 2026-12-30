<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Rest;

final class ApiRouteCatalog
{
    private array $routes;

    public function __construct(private readonly string $moduleSlug)
    {
        $this->routes = [
            'tickets' => '/tickets',
            'ticket.detail' => '/tickets/{id}',
            'ticket.thread' => '/tickets/{id}/threads',
            'ticket.status' => '/tickets/{id}/status',
            'ticket.attachment' => '/tickets/{id}/attachments',
            'statuses' => '/statuses',
            'priorities' => '/priorities',
            'categories' => '/categories',
            'import.dry_run' => '/import/supportcandy/dry-run',
            'import.run' => '/import/supportcandy/run',
        ];
    }

    public function has(string $route): bool
    {
        return isset($this->routes[$route]);
    }

    public function path(string $route): string
    {
        if (!$this->has($route)) {
            throw new RestValidationException('Unknown API route: ' . $route);
        }

        return '/api/' . $this->moduleSlug . $this->routes[$route];
    }

    public function all(): array
    {
        return $this->routes;
    }
}
