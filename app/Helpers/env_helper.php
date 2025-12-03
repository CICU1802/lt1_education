<?php

declare(strict_types=1);

use Dotenv\Dotenv;

if (!function_exists('env')) {
    function env(string $key, $default = null)
    {
        static $loaded = false;
        static $values = [];

        if (!$loaded) {
            $rootPath = dirname(__DIR__, 2);
            $envFile = $rootPath . '/.env';

            if (!file_exists($envFile)) {
                $example = $rootPath . '/.env.example';
                if (file_exists($example)) {
                    copy($example, $envFile);
                }
            }

            if (file_exists($envFile)) {
                $dotenv = Dotenv::createMutable($rootPath);
                $dotenv->safeLoad();
                $values = $_ENV;
            }

            $loaded = true;
        }

        if (array_key_exists($key, $_ENV)) {
            return $_ENV[$key];
        }

        $envValue = getenv($key);
        if ($envValue !== false) {
            return $envValue;
        }

        if (array_key_exists($key, $values)) {
            return $values[$key];
        }

        return $default;
    }
}

if (!function_exists('config')) {
    function config(string $key, $default = null)
    {
        static $cache = [];

        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (!isset($cache[$file])) {
            $path = dirname(__DIR__, 2) . "/config/{$file}.php";
            if (file_exists($path)) {
                $cache[$file] = require $path;
            } else {
                return $default;
            }
        }

        $value = $cache[$file];
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }

        return $value;
    }
}
