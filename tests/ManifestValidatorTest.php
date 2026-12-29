<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/Contracts/ZeroCdnManifest.php';
require_once __DIR__ . '/../src/Contracts/NexumExtensionContract.php';
require_once __DIR__ . '/../src/Validator/ExtensionManifestValidator.php';

use NexumCore\Sdk\Validator\ExtensionManifestValidator;

$validator = new ExtensionManifestValidator();

// 1. Эталонный модуль обязан проходить все проверки
$good = $validator->validateDirectory(__DIR__ . '/../stubs/sample-module');
if (! $good['ok']) {
    fwrite(STDERR, "FAIL: sample-module failed validation: " . implode('; ', $good['errors']) . "\n");
    exit(1);
}

// 2. Модуль с Google Fonts при zero_cdn_compatible=true обязан блокироваться
$tmp = sys_get_temp_dir() . '/nx-sdk-test-' . bin2hex(random_bytes(4));
mkdir($tmp, 0777, true);
file_put_contents($tmp . '/module.json', json_encode([
    'slug' => 'bad-cdn-module',
    'name' => 'Bad CDN',
    'version' => '1.0.0',
    'requires' => ['php' => '>=8.5', 'nexum_core' => '>=3.168.0'],
    'zero_cdn_compatible' => true,
    'external_domains' => [],
    'provider' => 'Modules\\Bad\\Provider',
]));
file_put_contents($tmp . '/view.blade.php', '<link href="https://fonts.googleapis.com/css2?family=Inter">');
file_put_contents($tmp . '/evil.php', '<?php eval($x);');

$bad = $validator->validateDirectory($tmp);
array_map('unlink', glob($tmp . '/*') ?: []);
rmdir($tmp);

if ($bad['ok'] || count($bad['errors']) < 2) {
    fwrite(STDERR, "FAIL: validator missed Zero-CDN or eval() violation!\n");
    exit(1);
}

fwrite(STDOUT, "OK: All NEXUM-CORE Extension SDK validator assertions passed.\n");
exit(0);
