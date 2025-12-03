<?php

declare(strict_types=1);

namespace App\Helpers {

class AssetManager
{
    private static ?self $instance = null;
    private array $css = [];
    private array $js = [];

    private function __construct()
    {
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public function addCss(string $file): self
    {
        if (!in_array($file, $this->css, true)) {
            $this->css[] = $file;
        }

        return $this;
    }

    public function addCssArray(array $files): self
    {
        foreach ($files as $file) {
            $this->addCss($file);
        }

        return $this;
    }

    public function addScript(string $file): self
    {
        if (!in_array($file, $this->js, true)) {
            $this->js[] = $file;
        }

        return $this;
    }

    public function addScriptArray(array $files): self
    {
        foreach ($files as $file) {
            $this->addScript($file);
        }

        return $this;
    }

    public function getCss(): array
    {
        return $this->css;
    }

    public function getScripts(): array
    {
        return $this->js;
    }

    public function renderCss(): void
    {
        foreach ($this->css as $file) {
            echo '<link rel="stylesheet" href="' . htmlspecialchars(\asset_url($file), ENT_QUOTES, 'UTF-8') . '">' . PHP_EOL;
        }
    }

    public function renderScripts(): void
    {
        foreach ($this->js as $file) {
            echo '<script src="' . htmlspecialchars(\asset_url($file), ENT_QUOTES, 'UTF-8') . '" defer></script>' . PHP_EOL;
        }
    }

    public function hasAssets(): bool
    {
        return !empty($this->css) || !empty($this->js);
    }

    public function reset(): void
    {
        $this->css = [];
        $this->js = [];
    }
}

}

namespace {

    use App\Helpers\AssetManager;

    if (!function_exists('assets')) {
        function assets(): AssetManager
        {
            return AssetManager::getInstance();
        }
    }

    if (!function_exists('add_css')) {
        function add_css(string $file): AssetManager
        {
            return AssetManager::getInstance()->addCss($file);
        }
    }

    if (!function_exists('add_script')) {
        function add_script(string $file): AssetManager
        {
            return AssetManager::getInstance()->addScript($file);
        }
    }
}
