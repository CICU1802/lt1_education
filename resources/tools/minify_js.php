<?php

declare(strict_types=1);

$rootDir = dirname(__DIR__, 2);
$sourceDir = $rootDir . '/resources/js/';
$outputDir = $rootDir . '/public/assets/js/';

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

$targets = ['main.js'];

foreach ($targets as $file) {
    $sourcePath = $sourceDir . $file;
    if (!is_file($sourcePath)) {
        fwrite(STDERR, "Missing JS asset: {$file}" . PHP_EOL);
        continue;
    }

    $contents = file_get_contents($sourcePath);
    $minified = preg_replace('!/\*.*?\*/!s', '', $contents);
    $minified = preg_replace('/\/\/[^\r\n]*/', '', $minified);
    $minified = preg_replace('/\s+/', ' ', $minified);
    $minified = preg_replace('/\s*([{};,:()\[\]])\s*/', '$1', $minified);
    $minified = str_replace(';}', '}', $minified);
    $minified = trim($minified);

    $outputPath = $outputDir . str_replace('.js', '.min.js', $file);
    file_put_contents($outputPath, $minified);
    echo "Minified {$file} -> " . basename($outputPath) . PHP_EOL;
}

