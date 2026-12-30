<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Mapping;

final class ExtrafieldCatalog
{
    private function __construct(private readonly array $fields)
    {
    }

    public static function letsfixDefaults(): self
    {
        return new self([
            'device_type' => ['type' => 'string', 'label' => 'Device type'],
            'device_brand' => ['type' => 'string', 'label' => 'Device brand'],
            'device_model' => ['type' => 'string', 'label' => 'Device model'],
            'reception_visual_inspection' => ['type' => 'text', 'label' => 'Reception visual inspection'],
            'sc_ticket_id' => ['type' => 'string', 'label' => 'SupportCandy ticket ID'],
            'sc_customer_id' => ['type' => 'string', 'label' => 'SupportCandy customer ID'],
            'sc_agent_id' => ['type' => 'string', 'label' => 'SupportCandy agent ID'],
            'sc_attachment_id' => ['type' => 'string', 'label' => 'SupportCandy attachment ID'],
            'ticket_origin' => ['type' => 'string', 'label' => 'Ticket origin'],
        ]);
    }

    public static function fromArray(array $fields): self
    {
        foreach ($fields as $code => $definition) {
            if (!is_string($code) || trim($code) === '') {
                throw new MappingException('Invalid extrafield code.');
            }
            if (!is_array($definition) || !isset($definition['type'])) {
                throw new MappingException('Invalid extrafield definition: ' . $code);
            }
        }

        return new self($fields);
    }

    public function has(string $code): bool
    {
        return isset($this->fields[$code]);
    }

    public function get(string $code): array
    {
        if (!$this->has($code)) {
            throw new MappingException('Unknown extrafield: ' . $code);
        }

        return $this->fields[$code];
    }

    public function all(): array
    {
        return $this->fields;
    }
}
