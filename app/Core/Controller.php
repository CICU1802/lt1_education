<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

abstract class Controller
{
    protected Database $db;

    public function __construct()
    {
        $this->db = App::get('db');
    }

    protected function render(string $viewPath, array $data = []): void
    {
        $basePath = dirname(__DIR__, 2);
        $relative = ltrim($viewPath, '/');
        $viewFile = $basePath . '/resources/views/' . $relative;
        $viewFile = str_ends_with($viewFile, '.php') ? $viewFile : $viewFile . '.php';

        if (!file_exists($viewFile)) {
            $legacy = $basePath . '/views/' . $relative;
            $legacy = str_ends_with($legacy, '.php') ? $legacy : $legacy . '.php';

            if (!file_exists($legacy)) {
                throw new RuntimeException("View not found: {$viewFile}");
            }

            $viewFile = $legacy;
        }

        extract($data, EXTR_SKIP);

        include $viewFile;
    }

    protected function addCss(string $file): self
    {
        assets()->addCss($file);
        return $this;
    }

    protected function addScript(string $file): self
    {
        assets()->addScript($file);
        return $this;
    }

    protected function addCssArray(array $files): self
    {
        assets()->addCssArray($files);
        return $this;
    }

    protected function addScriptArray(array $files): self
    {
        assets()->addScriptArray($files);
        return $this;
    }
}
