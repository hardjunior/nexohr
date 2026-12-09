<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $template, array $data = [], string $layout = 'app'): void
    {
        $templatesRoot = dirname(__DIR__, 2) . '/templates';
        $pageFile = $templatesRoot . '/pages/' . $template . '.php';
        if (!is_file($pageFile)) {
            throw new \RuntimeException("Template not found: {$template}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $pageFile;
        $content = (string) ob_get_clean();

        $layoutFile = $templatesRoot . '/layouts/' . $layout . '.php';
        if (!is_file($layoutFile)) {
            echo $content;
            return;
        }

        require $layoutFile;
    }
}
