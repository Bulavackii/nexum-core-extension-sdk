<?php

declare(strict_types=1);

namespace NexumCore\Sdk\Validator;

use NexumCore\Sdk\Contracts\ZeroCdnManifest;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use ZipArchive;

/**
 * Локальный CLI-валидатор расширений NEXUM-CORE (MIT).
 *
 * Проверяет перед сборкой и подачей в Маркет:
 *   1. Схему `module.json` (slug, SemVer, requires, PSR-4 provider).
 *   2. Совместимость с Zero-CDN / 152-ФЗ (запрет скрытых внешних CDN).
 *   3. Отсутствие опасных PHP-вызовов (eval, shell_exec, system, proc_open, unserialize).
 *   4. Для ZIP-пакетов — защиту от Path Traversal (`../`) и Unix symlinks (`S_IFLNK`).
 */
final class ExtensionManifestValidator
{
    private const FORBIDDEN_PHP_PATTERN = '/\b(?:eval|exec|shell_exec|system|passthru|proc_open|popen|pcntl_exec)\s*\(/i';
    private const FORBIDDEN_CDN_PATTERN = '/https?:\/\/(?:fonts\.googleapis\.com|fonts\.gstatic\.com|fonts\.bunny\.net|cdn\.jsdelivr\.net|cdnjs\.cloudflare\.com|unpkg\.com|www\.google\.com\/recaptcha|www\.googletagmanager\.com)/i';

    /**
     * @return array{ok: bool, manifest: ?ZeroCdnManifest, errors: list<string>, warnings: list<string>}
     */
    public function validateDirectory(string $dir): array
    {
        $errors = [];
        $warnings = [];
        $manifest = null;

        if (! is_dir($dir)) {
            return ['ok' => false, 'manifest' => null, 'errors' => ["Директория не найдена: {$dir}"], 'warnings' => []];
        }

        $manifestPath = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . 'module.json';
        if (! is_file($manifestPath)) {
            $errors[] = 'Отсутствует обязательный файл module.json в корне расширения.';
        } else {
            $raw = file_get_contents($manifestPath);
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (! is_array($decoded)) {
                $errors[] = 'Файл module.json содержит невалидный JSON.';
            } else {
                $manifest = ZeroCdnManifest::fromArray($decoded);
                $errors = array_merge($errors, $this->validateManifestSchema($manifest));
            }
        }

        // Сканируем исходники внутри модуля
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS));
        /** @var SplFileInfo $file */
        foreach ($it as $file) {
            if (! $file->isFile()) {
                continue;
            }

            $rel = ltrim(str_replace([$dir, '\\'], ['', '/'], $file->getPathname()), '/');
            $ext = strtolower($file->getExtension());
            $content = (string) file_get_contents($file->getPathname());

            if ($ext === 'php') {
                if (preg_match(self::FORBIDDEN_PHP_PATTERN, $content, $m) === 1) {
                    $errors[] = "Запрещённый системный вызов `{$m[0]}` в файле {$rel}.";
                }
                if (preg_match('/\bunserialize\s*\(/i', $content) === 1 && ! str_contains($content, 'allowed_classes')) {
                    $errors[] = "Небезопасный unserialize() без ['allowed_classes' => false] в файле {$rel}.";
                }
                if (! str_ends_with($rel, '.blade.php') && ! str_contains($content, 'declare(strict_types=1)')) {
                    $warnings[] = "Рекомендуется добавить declare(strict_types=1) в {$rel}.";
                }
            }

            if (in_array($ext, ['php', 'css', 'js', 'html'], true) && $manifest?->zeroCdnCompatible) {
                if (preg_match(self::FORBIDDEN_CDN_PATTERN, $content, $m) === 1) {
                    $errors[] = "Нарушение Zero-CDN (152-ФЗ): найден внешний URL `{$m[0]}` в {$rel}.";
                }
            }
        }

        return [
            'ok'       => $errors === [],
            'manifest' => $manifest,
            'errors'   => $errors,
            'warnings' => $warnings,
        ];
    }

    /**
     * Проверка ZIP-архива модуля на Zip-Slip и Unix symlinks.
     *
     * @return array{ok: bool, errors: list<string>}
     */
    public function validateZipSafety(string $zipPath): array
    {
        if (! class_exists(ZipArchive::class)) {
            return ['ok' => false, 'errors' => ['Расширение PHP ext-zip не загружено.']];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::RDONLY) !== true) {
            return ['ok' => false, 'errors' => ["Не удалось открыть ZIP-архив: {$zipPath}"]];
        }

        $errors = [];
        $unixOpsys = defined('ZipArchive::OPSYS_UNIX') ? ZipArchive::OPSYS_UNIX : 3;

        try {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                $norm = str_replace('\\', '/', $name);

                if (str_contains($norm, "\0") || str_starts_with($norm, '/') || preg_match('~^[A-Za-z]:~', $norm) === 1) {
                    $errors[] = "Абсолютный или повреждённый путь в ZIP: {$name}";
                    continue;
                }

                foreach (explode('/', rtrim($norm, '/')) as $seg) {
                    if ($seg === '..') {
                        $errors[] = "Обнаружен Zip-Slip (`..`) в архиве: {$name}";
                        break;
                    }
                }

                $opsys = 0;
                $attr = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attr)) {
                    $mode = ($attr >> 16) & 0177777;
                    if (($opsys === $unixOpsys || $mode !== 0) && (($mode & 0170000) === 0120000)) {
                        $errors[] = "Символическая ссылка (symlink) запрещена в архиве: {$name}";
                    }
                }
            }
        } finally {
            $zip->close();
        }

        return ['ok' => $errors === [], 'errors' => $errors];
    }

    /** @return list<string> */
    private function validateManifestSchema(ZeroCdnManifest $m): array
    {
        $errors = [];

        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)+$/', $m->slug) !== 1) {
            $errors[] = "Невалидный slug `{$m->slug}` (ожидается формат `vendor-module`, строчная латиница и дефисы).";
        }
        if (trim($m->name) === '') {
            $errors[] = 'Поле `name` в module.json обязательно.';
        }
        if (preg_match('/^\d+\.\d+\.\d+(?:-[0-9A-Za-z.-]+)?$/', $m->version) !== 1) {
            $errors[] = "Невалидная SemVer-версия `{$m->version}` (пример: `1.0.0`).";
        }
        if (trim($m->requiresPhp) === '' || trim($m->requiresCore) === '') {
            $errors[] = 'Обязательны поля `requires.php` и `requires.nexum_core`.';
        }
        if (preg_match('/^[A-Za-z_][A-Za-z0-9_\\\\]+$/', $m->provider) !== 1) {
            $errors[] = "Некорректный PSR-4 класс провайдера `{$m->provider}`.";
        }
        if ($m->zeroCdnCompatible && $m->externalDomains !== []) {
            $errors[] = 'Противоречие Zero-CDN: `zero_cdn_compatible=true` несовместим с непустым `external_domains`.';
        }

        return $errors;
    }
}
