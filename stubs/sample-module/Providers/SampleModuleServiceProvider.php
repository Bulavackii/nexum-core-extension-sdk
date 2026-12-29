<?php

declare(strict_types=1);

namespace Modules\AcmeDelivery\Providers;

use NexumCore\Sdk\Contracts\NexumExtensionContract;
use NexumCore\Sdk\Contracts\ZeroCdnManifest;

/**
 * Эталонный провайдер модуля для NEXUM-CORE (Laravel 13).
 * При установке внутри CMS наследуется от Illuminate\Support\ServiceProvider.
 */
final class SampleModuleServiceProvider implements NexumExtensionContract
{
    public function slug(): string
    {
        return 'acme-delivery-widget';
    }

    public function version(): string
    {
        return '1.0.0';
    }

    public function manifest(): ZeroCdnManifest
    {
        $raw = (string) file_get_contents(__DIR__ . '/../module.json');
        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return ZeroCdnManifest::fromArray($decoded);
    }

    public function viewsPath(): ?string
    {
        return __DIR__ . '/../Views';
    }

    public function migrationsPath(): ?string
    {
        return null;
    }
}
