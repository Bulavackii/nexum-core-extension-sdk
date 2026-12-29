# NEXUM-CORE Extension SDK (`MIT`)

Официальный открытый SDK для веб-студий, интеграторов и PHP-разработчиков: контракты модулей, скелеты кастомного модуля и дочерней темы (на дизайн-токенах **OKLCH / WCAG AAA**), а также локальный CLI-валидатор манифеста и совместимости с режимом **Zero-CDN (152-ФЗ)**.

> Сайт платформы: **[nexum-core.ru](https://nexum-core.ru)** · Для веб-студий (`Agency`): **[nexum-core.ru/solutions/agencies](https://nexum-core.ru/solutions/agencies)** · Бесплатное ядро `Start (0 ₽)`: **[nexum-core.ru/pricing#start](https://nexum-core.ru/pricing#start)**

---

## Зачем нужен этот SDK

1. **Изоляция кастомного кода:** ваши модули и дочерние темы живут в собственных директориях и **никогда не затираются** при подписанных обновлениях ядра NEXUM-CORE (`v3.168+`).
2. **Гарантия Zero-CDN / 152-ФЗ:** встроенный валидатор проверяет, что расширение не тянет скрытые Google Fonts, Bunny Fonts, `unpkg`, `jsdelivr` или reCAPTCHA, если оно заявлено как `zero_cdn_compatible: true`.
3. **Готовность к NEXUM Market (80% автору / 20% платформе):** прохождение локального `nexum-ext-validate` и PHPStan Level 6 — обязательный первый этап сертификации и подписи пакета Ed25519 для публикации в Маркете.

---

## Быстрый старт (3 минуты)

```bash
# 1. Клонируйте SDK
git clone https://github.com/Bulavackii/nexum-core-extension-sdk.git
cd nexum-core-extension-sdk

# 2. Проверьте эталонный модуль локальным валидатором (требуется PHP 8.5+)
php bin/nexum-ext-validate ./stubs/sample-module

# 3. Запустите встроенный набор самопроверки валидатора
php tests/ManifestValidatorTest.php
```

---

## Структура SDK

```text
├── bin/
│   └── nexum-ext-validate             # Локальный CLI-валидатор модуля / ZIP-пакета
├── src/
│   ├── Contracts/
│   │   ├── NexumExtensionContract.php # Публичный контракт модуля NEXUM-CORE
│   │   └── ZeroCdnManifest.php        # Строгий readonly DTO для module.json
│   └── Validator/
│       └── ExtensionManifestValidator.php
├── stubs/
│   ├── sample-module/                 # Готовый скелет изолированного модуля (Laravel 13)
│   │   ├── module.json
│   │   ├── Providers/SampleModuleServiceProvider.php
│   │   ├── Http/Controllers/SampleWidgetController.php
│   │   ├── Routes/web.php
│   │   └── Views/widget.blade.php
│   └── child-theme/                   # Скелет дочерней темы поверх nexum-tokens.css (OKLCH AAA)
│       ├── theme.json
│       └── overrides/tokens.css
├── tests/
│   └── ManifestValidatorTest.php
├── phpstan.neon                       # PHPStan Level 6 конфиг
├── CONTRIBUTING.md
└── LICENSE                            # MIT
```

---

## Контракт манифеста `module.json`

```json
{
    "slug": "acme-delivery-widget",
    "name": "ACME Виджет расчёта доставки",
    "version": "1.0.0",
    "description": "Изолированный виджет доставки без внешних CDN-зависимостей.",
    "requires": {
        "php": ">=8.5",
        "nexum_core": ">=3.168.0"
    },
    "zero_cdn_compatible": true,
    "external_domains": [],
    "provider": "Modules\\AcmeDelivery\\Providers\\SampleModuleServiceProvider"
}
```

### Что проверяет `bin/nexum-ext-validate`
- Корректность `module.json` (slug `^[a-z0-9-]+$`, SemVer `version`, `requires.php`, `requires.nexum_core`, PSR-4 `provider`).
- Совместимость с **Zero-CDN (152-ФЗ)**: при `zero_cdn_compatible: true` запрещены `external_domains` и любые ссылки в Blade/CSS/JS на `fonts.googleapis.com`, `fonts.bunny.net`, `unpkg.com`, `cdn.jsdelivr.net`, `cdnjs.cloudflare.com`, `recaptcha`.
- Статический аудит безопасности PHP: запрещены `eval()`, `shell_exec()`, `system()`, `passthru()`, `proc_open()`, небезопасный `unserialize()`.
- При проверке `.zip`-архива: защита от **Zip-Slip** (`../`, абсолютные пути) и **Unix symlinks** (`S_IFLNK`).

---

## Кастомизация оформления (`stubs/child-theme`)

Дочерняя тема переопределяет **только** CSS-токены из `nexum-tokens.css` (OKLCH + HEX, WCAG AAA):

```css
:root,
[data-theme="light"] {
  --nx-accent-h: 162; /* Бренд-оттенок (сервер удерживает перцепционную яркость L под WCAG AAA) */
  --nx-radius-md: 6px;
}
```

---

## Полезные ссылки
- Документация и живые витрины: https://nexum-core.ru
- Калькулятор TCO (NEXUM-CORE vs 1С-Битрикс): https://nexum-core.ru/compare/vs-bitrix
- Сайт клиники по 152-ФЗ (Zero-CDN): https://nexum-core.ru/solutions/clinic-152fz
- Telegram-канал разработчика: https://t.me/nexum_core
