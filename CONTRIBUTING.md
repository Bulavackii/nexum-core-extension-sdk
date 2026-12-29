# Contributing to NEXUM-CORE Extension SDK

Мы приветствуем Pull Requests с улучшениями контрактов, примеров модулей, дочерних тем и правил CLI-валидатора.

## Инженерные стандарты
1. **PHP 8.5+ и строгая типизация:** каждый PHP-файл начинается с `declare(strict_types=1);`.
2. **Статический анализ:** код обязан проходить `phpstan analyse` на уровне **Level 6** (`phpstan.neon`).
3. **Zero-CDN по умолчанию:** примеры шаблонов, тем и виджетов не должны подключать внешние шрифты, скрипты или трекеры.
4. **Безопасность:** запрещены `eval`, `exec`, `shell_exec`, `system`, `passthru`, `unserialize` без `allowed_classes => false`, а также неэкранированный пользовательский HTML в Blade.
5. **Чистая лицензия:** все вклады в данный репозиторий распространяются под лицензией **MIT**.

## Проверка перед PR
```bash
php bin/nexum-ext-validate ./stubs/sample-module
php tests/ManifestValidatorTest.php
```
