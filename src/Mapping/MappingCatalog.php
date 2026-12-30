<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Mapping;

final class MappingCatalog
{
    private function __construct(private readonly array $catalog)
    {
    }

    public static function create(array $catalog): self
    {
        foreach ($catalog as $domain => $entries) {
            if (!is_string($domain) || trim($domain) === '' || !is_array($entries)) {
                throw new MappingException('Invalid mapping catalog.');
            }

            foreach ($entries as $source => $target) {
                if (!is_string($source) || trim($source) === ''
                    || !is_string($target) || trim($target) === '') {
                    throw new MappingException('Invalid mapping entry in domain: ' . $domain);
                }
            }
        }

        return new self($catalog);
    }

    public function resolve(string $domain, string $sourceValue): string
    {
        if (!isset($this->catalog[$domain])) {
            throw new MappingException('Unknown mapping domain: ' . $domain);
        }

        if (!array_key_exists($sourceValue, $this->catalog[$domain])) {
            throw new MappingException(
                'No ' . $domain . ' mapping for: ' . $sourceValue
            );
        }

        return $this->catalog[$domain][$sourceValue];
    }

    public function all(string $domain): array
    {
        if (!isset($this->catalog[$domain])) {
            throw new MappingException('Unknown mapping domain: ' . $domain);
        }

        return $this->catalog[$domain];
    }
}
