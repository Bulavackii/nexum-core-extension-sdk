<?php

declare(strict_types=1);

namespace NexumCore\Sdk\Contracts;

/**
 * Неизменяемый DTO манифеста расширения (`module.json`).
 */
final readonly class ZeroCdnManifest
{
    /**
     * @param list<string> $externalDomains
     */
    public function __construct(
        public string $slug,
        public string $name,
        public string $version,
        public string $description,
        public string $requiresPhp,
        public string $requiresCore,
        public bool $zeroCdnCompatible,
        public array $externalDomains,
        public string $provider,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            slug: (string) ($data['slug'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            version: (string) ($data['version'] ?? ''),
            description: (string) ($data['description'] ?? ''),
            requiresPhp: (string) ($data['requires']['php'] ?? ''),
            requiresCore: (string) ($data['requires']['nexum_core'] ?? ''),
            zeroCdnCompatible: (bool) ($data['zero_cdn_compatible'] ?? false),
            externalDomains: array_values(array_map('strval', (array) ($data['external_domains'] ?? []))),
            provider: (string) ($data['provider'] ?? ''),
        );
    }
}
