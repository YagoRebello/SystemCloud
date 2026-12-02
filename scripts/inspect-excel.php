<?php

require __DIR__.'/../vendor/autoload.php';

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$path = $argv[1] ?? null;
if (! $path || ! is_file($path)) {
    fwrite(STDERR, "Uso: php inspect-excel.php <caminho>\n");
    exit(1);
}

$reader = new App\Services\XlsxStreamingReader;
$sheets = $reader->sheetNames($path);

echo "Sheets:\n";
foreach ($sheets as $i => $name) {
    echo ($i + 1).". {$name}\n";
}

$target = $reader->findClientesSheetName($path) ?? ($sheets[1] ?? $sheets[0] ?? null);
if ($target === null) {
    exit(0);
}

$sheetPath = $reader->resolveSheetPath($path, $target);
$scan = $reader->scanSheet($path, $sheetPath);

echo "\nAba: {$target} (linha de cabeçalho: {$scan['header_row']})\n";
echo "Headers:\n";
foreach ($scan['headers'] as $index => $header) {
    echo "  [{$index}] {$header}\n";
}

echo "\nSample row:\n";
$sample = $scan['rows'][0] ?? [];
foreach ($sample as $index => $value) {
    echo "  [{$index}] ".($value ?? '—')."\n";
}

echo "\nTotal clientes (linhas com dados): {$scan['total']}\n";