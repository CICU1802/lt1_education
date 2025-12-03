<?php

declare(strict_types=1);

if (!function_exists('app_base_path')) {
    function app_base_path(): string
    {
        static $base;

        if ($base !== null) {
            return $base;
        }

        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $directory = str_replace('\\', '/', dirname($scriptName));

        if ($directory === '/' || $directory === '.') {
            $directory = '';
        }

        $base = rtrim($directory, '/');

        return $base;
    }
}

if (!function_exists('app_base_url')) {
    function app_base_url(): string
    {
        $base = app_base_path();
        return $base === '' ? '/' : $base . '/';
    }
}

if (!function_exists('url_for')) {
    function url_for(string $path = ''): string
    {
        $base = app_base_path();
        $trimmed = ltrim($path, '/');

        if ($trimmed === '') {
            return $base === '' ? '/' : $base . '/';
        }

        return ($base === '' ? '' : $base) . '/' . $trimmed;
    }
}

if (!function_exists('asset_url')) {
    function asset_url(string $assetPath): string
    {
        $trimmed = ltrim($assetPath, '/');

        if (!str_starts_with($trimmed, 'assets/')) {
            if (str_starts_with($trimmed, 'css/') || str_starts_with($trimmed, 'js/')) {
                $trimmed = 'assets/' . $trimmed;
            }
        }

        $url = url_for($trimmed);
        $publicPath = dirname(__DIR__, 2) . '/public/' . $trimmed;

        if (is_file($publicPath)) {
            $version = filemtime($publicPath);
            if ($version !== false) {
                $separator = strpos($url, '?') === false ? '?' : '&';
                $url .= $separator . 'v=' . $version;
            }
        }

        return $url;
    }
}

if (!function_exists('redirect_to')) {
    function redirect_to(string $path): void
    {
        header('Location: ' . url_for($path));
        exit;
    }
}
