<?php

declare(strict_types=1);

const MAX_LINE_LENGTH = 120;

/**
 * @return list<string> "path:line" for every PHP line longer than the limit
 */
function linesTooLong(string $directory): array
{
    $root = dirname(__DIR__, 2);
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$directory));
    $found = [];

    foreach ($files as $file) {
        if (! $file instanceof SplFileInfo || $file->getExtension() !== 'php') {
            continue;
        }

        foreach (file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [] as $index => $line) {
            // PHPDoc `@method` tags must stay on one line, so they may run past the limit.
            if (mb_strlen($line) > MAX_LINE_LENGTH && ! str_contains($line, '* @method ')) {
                $found[] = substr($file->getPathname(), strlen($root) + 1).':'.($index + 1);
            }
        }
    }

    sort($found);

    return $found;
}

it('keeps PHP lines within 120 characters', function (string $directory) {
    expect(linesTooLong($directory))->toBe([]);
})->with(['src', 'tests', 'config', 'workbench']);
