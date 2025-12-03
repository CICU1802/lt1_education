<?php

declare(strict_types=1);

if (!function_exists('render_partial')) {
    function render_partial(string $partialPath, array $data = []): void
    {
        $fullPath = dirname(__DIR__, 2) . '/resources/views/components/' . ltrim($partialPath, '/');

        if (!str_ends_with($fullPath, '.php')) {
            $fullPath .= '.php';
        }

        if (!file_exists($fullPath)) {
            trigger_error("Partial not found: {$fullPath}", E_USER_WARNING);
            return;
        }

        extract($data, EXTR_SKIP);

        include $fullPath;
    }
}

if (!function_exists('get_partial')) {
    function get_partial(string $partialPath, array $data = []): string
    {
        ob_start();
        render_partial($partialPath, $data);
        return (string) ob_get_clean();
    }
}

if (!function_exists('render_component')) {
    function render_component(string $componentName, array $data = [], array $wrapperAttrs = []): void
    {
        $attrs = '';
        foreach ($wrapperAttrs as $key => $value) {
            $attrs .= ' ' . htmlspecialchars($key, ENT_QUOTES, 'UTF-8') . '="' . htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') . '"';
        }

        echo "<div{$attrs}>";
        render_partial($componentName, $data);
        echo '</div>';
    }
}
