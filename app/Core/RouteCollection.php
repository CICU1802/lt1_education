<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Lightweight route builder that supports prefixes and middleware groups
 * while remaining compatible with the array structure expected by the
 * custom router.
 */
class RouteCollection
{
    /**
     * @var array<string, array<string, array{handler:mixed,middleware:array<int,string>}>>
     */
    private array $routes = [];

    /**
     * @var array<int, array{prefix:string,middleware:array<int,string>}>
     */
    private array $groupStack = [];

    public function get(string $uri, mixed $handler, array $middleware = []): self
    {
        return $this->addRoute('GET', $uri, $handler, $middleware);
    }

    public function post(string $uri, mixed $handler, array $middleware = []): self
    {
        return $this->addRoute('POST', $uri, $handler, $middleware);
    }

    public function put(string $uri, mixed $handler, array $middleware = []): self
    {
        return $this->addRoute('PUT', $uri, $handler, $middleware);
    }

    public function patch(string $uri, mixed $handler, array $middleware = []): self
    {
        return $this->addRoute('PATCH', $uri, $handler, $middleware);
    }

    public function delete(string $uri, mixed $handler, array $middleware = []): self
    {
        return $this->addRoute('DELETE', $uri, $handler, $middleware);
    }

    /**
     * @param array{prefix?:string,middleware?:array<int,string>} $attributes
     */
    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $this->sanitizeGroupAttributes($attributes);

        $callback($this);

        array_pop($this->groupStack);
    }

    /**
     * @return array<string, array<string, array{handler:mixed,middleware:array<int,string>}>>
     */
    public function toArray(): array
    {
        return $this->routes;
    }

    private function addRoute(string $method, string $uri, mixed $handler, array $middleware = []): self
    {
        $method = strtoupper($method);
        $uri = $this->applyGroupPrefix($uri);
        $middleware = $this->mergeGroupMiddleware($middleware);

        if (!isset($this->routes[$method])) {
            $this->routes[$method] = [];
        }

        $this->routes[$method][$uri] = [
            'handler' => $handler,
            'middleware' => array_values(array_unique($middleware)),
        ];

        return $this;
    }

    /**
     * @param array{prefix?:string,middleware?:array<int,string>} $attributes
     * @return array{prefix:string,middleware:array<int,string>}
     */
    private function sanitizeGroupAttributes(array $attributes): array
    {
        $prefix = $attributes['prefix'] ?? '';
        $middleware = $attributes['middleware'] ?? [];

        if (!is_string($prefix)) {
            $prefix = '';
        }

        $middleware = array_values(array_filter(
            array_map('strval', $middleware),
            static fn (string $alias) => $alias !== ''
        ));

        return [
            'prefix' => $this->normalizePrefix($prefix),
            'middleware' => $middleware,
        ];
    }

    private function applyGroupPrefix(string $uri): string
    {
        $uri = $this->normalizeUri($uri);

        if ($this->groupStack === []) {
            return $uri;
        }

        $prefix = '';
        foreach ($this->groupStack as $group) {
            $prefix .= $group['prefix'];
        }

        return $this->normalizeUri($prefix . $uri);
    }

    private function mergeGroupMiddleware(array $middleware): array
    {
        $merged = [];

        foreach ($this->groupStack as $group) {
            $merged = array_merge($merged, $group['middleware']);
        }

        return array_merge($merged, $middleware);
    }

    private function normalizeUri(string $uri): string
    {
        $uri = '/' . ltrim($uri, '/');
        return $uri === '//' ? '/' : $uri;
    }

    private function normalizePrefix(string $prefix): string
    {
        $trimmed = '/' . trim($prefix, '/');
        if ($trimmed === '//') {
            return '';
        }

        return rtrim($trimmed, '/');
    }
}
