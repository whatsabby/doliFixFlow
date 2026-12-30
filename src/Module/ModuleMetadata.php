<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Module;

final class ModuleMetadata
{
    public function __construct(
        public readonly string $name,
        public readonly int $moduleNumber,
        public readonly string $version,
        public readonly string $moduleSlug,
        public readonly string $rightsClass,
        public readonly string $setupPage,
    ) {
    }

    public static function fromValues(array $values): self
    {
        foreach (['name', 'module_slug', 'rights_class', 'setup_page', 'version'] as $key) {
            if (!isset($values[$key]) || !is_string($values[$key]) || trim($values[$key]) === '') {
                throw new ModuleLifecycleException('Invalid module metadata key: ' . $key);
            }
        }

        if (!isset($values['module_number']) || !is_int($values['module_number']) || $values['module_number'] < 1) {
            throw new ModuleLifecycleException('Invalid module metadata key: module_number');
        }

        return new self(
            $values['name'],
            $values['module_number'],
            $values['version'],
            $values['module_slug'],
            $values['rights_class'],
            $values['setup_page'],
        );
    }
}
