<?php

declare(strict_types=1);

namespace App;

final class Renderer
{
    private string $viewsDir;
    private ?string $layout = null;
    /** @var array<string, string> */
    private array $sections = [];
    /** @var array<int, string> */
    private array $sectionStack = [];

    public function __construct(string $viewsDir)
    {
        $this->viewsDir = rtrim($viewsDir, DIRECTORY_SEPARATOR);
    }

    public function render(string $name, array $data = []): string
    {
        $this->layout = null;
        $this->sections = [];
        $this->sectionStack = [];

        $content = $this->includeTemplate($name, $data);

        if ($this->layout === null) {
            return $content;
        }

        // Render layout after the view has populated sections.
        return $this->includeTemplate($this->layout, $data);
    }

    // ---- Template API (Plates-like) ----

    public function layout(string $name): void
    {
        $this->layout = $name;
    }

    public function start(string $section): void
    {
        $this->sectionStack[] = $section;
        ob_start();
    }

    public function stop(): void
    {
        $section = array_pop($this->sectionStack);
        if ($section === null) {
            throw new \RuntimeException('stop() called without matching start().');
        }

        $this->sections[$section] = (string)ob_get_clean();
    }

    public function section(string $section, string $default = ''): string
    {
        return $this->sections[$section] ?? $default;
    }

    public function insert(string $name, array $data = []): void
    {
        echo $this->includeTemplate($name, $data);
    }

    public function e(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    // ---- Internals ----

    private function includeTemplate(string $name, array $data): string
    {
        $file = $this->viewsDir . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $name) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $file);
        }

        ob_start();
        extract($data, EXTR_SKIP);
        /** @noinspection PhpIncludeInspection */
        include $file;
        return (string)ob_get_clean();
    }
}
