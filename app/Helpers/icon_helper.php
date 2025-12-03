<?php

declare(strict_types=1);

function get_icon(string $name, array $attributes = []): string
{
    static $cache = [];

    $classes = ['icon', 'icon-' . $name];
    if (isset($attributes['class'])) {
        $classes[] = $attributes['class'];
        unset($attributes['class']);
    }

    $attrString = ' class="' . htmlspecialchars(implode(' ', $classes), ENT_QUOTES, 'UTF-8') . '"';
    foreach ($attributes as $key => $value) {
        $attrString .= sprintf(' %s="%s"', htmlspecialchars($key, ENT_QUOTES, 'UTF-8'), htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'));
    }

    if (!isset($cache[$name])) {
        $iconPath = dirname(__DIR__, 2) . '/public/assets/icons/' . $name . '.svg';
        if (is_file($iconPath)) {
            $cache[$name] = trim((string) file_get_contents($iconPath));
        } else {
            $cache[$name] = '<svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5"><circle cx="12" cy="12" r="10" /></svg>';
        }
    }

    $svg = $cache[$name];
    if (preg_match('/^<svg[^>]*>(.*)<\/svg>$/is', $svg, $matches)) {
        $inner = $matches[1];
        $svg = '<svg viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5">' . $inner . '</svg>';
    }

    return str_replace('<svg', '<svg' . $attrString, $svg);
}
