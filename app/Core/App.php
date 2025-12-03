<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use InvalidArgumentException;

class App
{
    protected static array $bindings = [];
    protected static array $instances = [];

    public static function bind(string $key, mixed $value, bool $shared = true): void
    {
        if ($value instanceof Closure) {
            self::$bindings[$key] = [
                'resolver' => $value,
                'shared' => $shared,
            ];

            if (!$shared) {
                unset(self::$instances[$key]);
            }

            return;
        }

        self::$bindings[$key] = [
            'resolver' => static fn () => $value,
            'shared' => true,
        ];

        self::$instances[$key] = $value;
    }

    public static function singleton(string $key, mixed $value): void
    {
        self::bind($key, $value, true);
    }

    public static function factory(string $key, Closure $resolver): void
    {
        self::bind($key, $resolver, false);
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::$bindings) || array_key_exists($key, self::$instances);
    }

    public static function get(string $key): mixed
    {
        if (array_key_exists($key, self::$instances)) {
            return self::$instances[$key];
        }

        if (!array_key_exists($key, self::$bindings)) {
            throw new InvalidArgumentException("No binding registered for key '{$key}'");
        }

        $binding = self::$bindings[$key];
        $resolver = $binding['resolver'];
        $value = $resolver();

        if ($value === null) {
            throw new InvalidArgumentException("Binding for key '{$key}' did not resolve to a value.");
        }

        if ($binding['shared']) {
            self::$instances[$key] = $value;
        }

        return $value;
    }
}
