<?php

declare(strict_types=1);

namespace NexumCore\Sdk\Contracts;

/**
 * Публичный контракт изолированного расширения NEXUM-CORE (MIT).
 *
 * Реализуется ServiceProvider-классом модуля. Расширение живёт в собственной
 * директории и не затрагивается при обновлениях ядра CMS.
 */
interface NexumExtensionContract
{
    /** Уникальный машинный идентификатор модуля (формат `vendor-name`). */
    public function slug(): string;

    /** Семантическая версия модуля (SemVer, например `1.0.0`). */
    public function version(): string;

    /** Описание Zero-CDN / 152-ФЗ совместимости и внешних доменов. */
    public function manifest(): ZeroCdnManifest;

    /** Путь к директории Blade-шаблонов модуля (или null, если UI не требуется). */
    public function viewsPath(): ?string;

    /** Путь к директории миграций PostgreSQL (или null). */
    public function migrationsPath(): ?string;
}
