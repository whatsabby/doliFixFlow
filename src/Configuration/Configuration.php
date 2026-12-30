<?php

declare(strict_types=1);

namespace Letsfix\Tickets\Configuration;

final class Configuration
{
    public static function resolve(array $values): array
    {
        foreach (['lf.profile.id', 'lf.module.slug', 'lf.api.base_prefix'] as $requiredKey) {
            if (!array_key_exists($requiredKey, $values)) {
                throw new InvalidConfigurationException(
                    'Missing required configuration key: ' . $requiredKey
                );
            }
        }

        $profile = $values['lf.profile.id'];
        if (!is_string($profile) || !in_array($profile, ['brand', 'generic'], true)) {
            throw new InvalidConfigurationException(
                'Invalid configuration value for lf.profile.id: expected brand or generic'
            );
        }

        foreach (['lf.module.slug', 'lf.api.base_prefix'] as $stringKey) {
            if (!is_string($values[$stringKey]) || trim($values[$stringKey]) === '') {
                throw new InvalidConfigurationException(
                    'Invalid configuration value for ' . $stringKey . ': expected non-empty string'
                );
            }
        }

        if (array_key_exists('lf.brand.enabled', $values)
            && !is_bool($values['lf.brand.enabled'])) {
            throw new InvalidConfigurationException(
                'Invalid configuration type for lf.brand.enabled: expected bool'
            );
        }

        if (array_key_exists('lf.brand.company_name', $values)
            && (!is_string($values['lf.brand.company_name'])
                || trim($values['lf.brand.company_name']) === '')) {
            throw new InvalidConfigurationException(
                'Invalid configuration value for lf.brand.company_name: expected non-empty string'
            );
        }

        $profileFile = dirname(__DIR__, 2) . '/config/profiles/' . $profile . '.php';
        $defaults = is_file($profileFile) ? require $profileFile : [];

        $resolved = array_replace($defaults, $values);

        ksort($resolved);
        return $resolved;
    }
}
