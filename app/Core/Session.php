<?php

declare(strict_types=1);

namespace App\Core;

class Session
{
    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function flash(string $key, mixed $value = null): mixed
    {
        if ($value === null) {
            if (!isset($_SESSION['_flash'][$key])) {
                return null;
            }

            $flash = $_SESSION['_flash'][$key];
            unset($_SESSION['_flash'][$key]);

            return $flash;
        }

        $_SESSION['_flash'][$key] = $value;
        return null;
    }

    public static function flushFlash(): void
    {
        if (empty($_SESSION['_flash'])) {
            return;
        }

        foreach (array_keys($_SESSION['_flash']) as $key) {
            unset($_SESSION['_flash'][$key]);
        }
    }
}
