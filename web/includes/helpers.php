<?php
/**
 * Small helpers shared by every partial.
 */

declare(strict_types=1);

/** Escape a value for safe output in HTML. */
function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Add a cache-busting version to an asset URL so browsers pick up edits. */
function asset(string $path): string
{
    $file = __DIR__ . '/../' . $path;
    $version = is_file($file) ? (string) filemtime($file) : '1';
    return h($path . '?v=' . $version);
}

/** Render a partial from includes/partials with optional variables. */
function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/partials/' . $name . '.php';
}

require __DIR__ . '/icons.php';
