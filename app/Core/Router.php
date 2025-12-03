<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;
use RuntimeException;

class Router
{
    private array $routes = [];
    private array $middlewareMap = [];
    private string $controllerNamespace;

    public function __construct(array $routes = [], string $controllerNamespace = 'App\\Http\\Controllers')
    {
        $this->routes = $routes;
        $this->controllerNamespace = rtrim($controllerNamespace, '\\');
        $this->middlewareMap = [
            'auth' => 'App\\Http\\Middlewares\\AuthMiddleware',
            'admin' => 'App\\Http\\Middlewares\\AdminMiddleware',
            'teacher' => 'App\\Http\\Middlewares\\TeacherMiddleware',
            'student' => 'App\\Http\\Middlewares\\StudentMiddleware',
        ];
    }

    public function dispatch(string $uri, string $method = 'GET')
    {
        $path = $this->normalizePath($uri);
        $method = strtoupper($method);

        if (!isset($this->routes[$method])) {
            return $this->notFound();
        }

        $routeMatch = $this->matchRoute($path, $this->routes[$method]);
        if ($routeMatch === null) {
            return $this->notFound();
        }

        [$handler, $middlewareList, $params] = $routeMatch;

        foreach ($middlewareList as $alias) {
            $this->runMiddleware($alias);
        }

        if (is_callable($handler)) {
            return $handler(...$params);
        }

        if (is_string($handler)) {
            if (str_contains($handler, '@')) {
                [$controller, $controllerMethod] = explode('@', $handler, 2);
                $controllerClass = $this->qualifyController($controller);
            } else {
                throw new RuntimeException('Invalid string handler. Use Controller@method syntax or callable.');
            }
        } elseif (is_array($handler) && count($handler) === 2) {
            [$controllerClass, $controllerMethod] = $handler;
        } else {
            throw new RuntimeException('Unsupported route handler definition.');
        }

        if (!class_exists($controllerClass)) {
            throw new RuntimeException("Controller {$controllerClass} not found");
        }

        $instance = App::has($controllerClass)
            ? App::get($controllerClass)
            : new $controllerClass();

        if (!method_exists($instance, $controllerMethod)) {
            throw new RuntimeException("Method {$controllerMethod} not found on controller {$controllerClass}");
        }

        return $instance->{$controllerMethod}(...$params);
    }

    public function registerMiddleware(string $alias, string $class): void
    {
        $this->middlewareMap[$alias] = $class;
    }

    private function normalizePath(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $scriptName = $_SERVER['SCRIPT_NAME'] ?? '';
        $scriptDir = $scriptName !== '' ? rtrim(str_replace('\\', '/', dirname($scriptName)), '/') : '/';
        if ($scriptDir !== '/' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir)) ?: '/';
        }

        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    private function runMiddleware(string $alias): void
    {
        if (!isset($this->middlewareMap[$alias])) {
            throw new InvalidArgumentException("Middleware alias '{$alias}' not registered");
        }

        $class = $this->middlewareMap[$alias];
        if (!class_exists($class)) {
            throw new RuntimeException("Middleware class '{$class}' not found");
        }

        $middleware = new $class();
        $result = $middleware->handle();
        if ($result === false) {
            exit;
        }
    }

    private function matchRoute(string $path, array $routes): ?array
    {
        if (isset($routes[$path])) {
            $route = $this->normalizeRouteDefinition($routes[$path]);
            return [$route['handler'], $route['middleware'], []];
        }

        foreach ($routes as $pattern => $definition) {
            if (!str_contains($pattern, '{')) {
                continue;
            }

            $parameterNames = [];
            $regex = $this->convertPatternToRegex($pattern, $parameterNames);
            if (preg_match($regex, $path, $matches)) {
                $params = [];
                foreach ($parameterNames as $index => $name) {
                    $params[] = $matches[$index + 1] ?? null;
                }

                $route = $this->normalizeRouteDefinition($definition);
                return [$route['handler'], $route['middleware'], $params];
            }
        }

        return null;
    }

    private function normalizeRouteDefinition(mixed $definition): array
    {
        if (is_array($definition) && $this->isList($definition)) {
            return [
                'handler' => $definition[0] ?? null,
                'middleware' => $definition[1] ?? [],
            ];
        }

        if (is_array($definition)) {
            return [
                'handler' => $definition['handler'] ?? null,
                'middleware' => $definition['middleware'] ?? [],
            ];
        }

        return [
            'handler' => $definition,
            'middleware' => [],
        ];
    }

    private function convertPatternToRegex(string $pattern, array &$parameterNames): string
    {
        $escaped = preg_replace_callback('/\{([^}]+)\}/', function (array $matches) use (&$parameterNames) {
            $parameterNames[] = $matches[1];
            return '([^/]+)';
        }, $pattern);

        $escaped = str_replace('/', '\/', $escaped);
        return '#^' . $escaped . '$#';
    }

    private function qualifyController(string $controller): string
    {
        $controller = ltrim($controller, '\\');
        if (str_contains($controller, '\\')) {
            return $controller;
        }

        $namespaced = $this->controllerNamespace . '\\' . $controller;
        if (class_exists($namespaced)) {
            return $namespaced;
        }

        if (class_exists($controller)) {
            return $controller;
        }

        return $namespaced;
    }

    private function isList(array $array): bool
    {
        $expectedKey = 0;
        foreach (array_keys($array) as $key) {
            if ($key !== $expectedKey) {
                return false;
            }
            $expectedKey++;
        }

        return true;
    }

    private function notFound(): void
    {
        http_response_code(404);
        echo '404 Not Found';
    }
}
