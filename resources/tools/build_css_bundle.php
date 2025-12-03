<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__, 2);
$sourceDir = $rootDir . '/resources/css/';
$outputDir = $rootDir . '/public/assets/css/';

if (!is_dir($sourceDir)) {
    fwrite(STDERR, "Source directory not found: {$sourceDir}" . PHP_EOL);
    exit(1);
}

if (!is_dir($outputDir) && !mkdir($outputDir, 0777, true) && !is_dir($outputDir)) {
    fwrite(STDERR, "Failed to create output directory: {$outputDir}" . PHP_EOL);
    exit(1);
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($sourceDir, RecursiveDirectoryIterator::SKIP_DOTS),
    RecursiveIteratorIterator::SELF_FIRST
);

foreach ($iterator as $item) {
    $relativePath = substr($item->getPathname(), strlen($sourceDir));
    $targetPath = $outputDir . $relativePath;

    if ($item->isDir()) {
        if (!is_dir($targetPath) && !mkdir($targetPath, 0777, true) && !is_dir($targetPath)) {
            fwrite(STDERR, "Failed to create directory: {$targetPath}" . PHP_EOL);
            exit(1);
        }
        continue;
    }

    if (!copy($item->getPathname(), $targetPath)) {
        fwrite(STDERR, "Failed to copy: {$relativePath}" . PHP_EOL);
        exit(1);
    }
}

$imports = [
    'base/design-tokens.css',
    'base/theme.css',
    'components/buttons.css',
    'components/modal.css',
    'components/cards.css',
    'components/forms.css',
    'components/alerts.css',
];

$bundle = '';
foreach ($imports as $file) {
    $path = $sourceDir . $file;
    if (!is_file($path)) {
        fwrite(STDERR, "Missing CSS dependency: {$file}" . PHP_EOL);
        exit(1);
    }
    $bundle .= "/* {$file} */\n" . file_get_contents($path) . "\n";
}

$mainPath = $sourceDir . 'main.css';
if (!is_file($mainPath)) {
    fwrite(STDERR, "Missing main.css" . PHP_EOL);
    exit(1);
}
$main = file_get_contents($mainPath);
$main = preg_replace('/^@import[^;]+;\s*/m', '', $main);
$bundle .= "/* main.css */\n" . $main;

$bundle = preg_replace('!/\*.*?\*/!s', '', $bundle);
$bundle = preg_replace('/\s+/', ' ', $bundle);
$bundle = preg_replace('/\s*([{};:,])\s*/', '$1', $bundle);
$bundle = preg_replace('/;}/', '}', $bundle);
$bundle = trim($bundle);

$outputPath = $outputDir . 'main.bundle.css';
file_put_contents($outputPath, $bundle);

echo "CSS bundle generated at public/assets/css/main.bundle.css" . PHP_EOL;
