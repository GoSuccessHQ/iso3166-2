<?php

declare(strict_types=1);

namespace GoSuccess\Iso3166\Tests\Unit;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Gives every test an empty directory for a copy of the package, and runs PHP on it.
 */
trait TemporaryDirectory
{
    private string $directory;

    #[Before]
    protected function createDirectory(): void
    {
        $this->directory = sys_get_temp_dir() . '/iso3166-2-' . bin2hex(random_bytes(8));
        mkdir($this->directory);
    }

    #[After]
    protected function removeDirectory(): void
    {
        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->directory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($files as $file) {
            \assert($file instanceof SplFileInfo);
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }

        rmdir($this->directory);
    }

    /**
     * @param list<string> $directories Directories of the package, for example `src`.
     */
    private function copyPackage(array $directories, string $target): void
    {
        $root = \dirname(__DIR__, 2);

        foreach ($directories as $directory) {
            mkdir("{$target}/{$directory}", recursive: true);
            $files = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator("{$root}/{$directory}", FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST,
            );

            foreach ($files as $file) {
                \assert($file instanceof SplFileInfo);
                $path = $target . substr($file->getPathname(), \strlen($root));
                $file->isDir() ? mkdir($path) : copy($file->getPathname(), $path);
            }
        }
    }

    /**
     * @param list<string> $arguments
     * @return array{int, string} Exit code and output, including errors.
     */
    private function php(array $arguments): array
    {
        $command = implode(' ', array_map(escapeshellarg(...), [\PHP_BINARY, ...$arguments]));
        exec($command . ' 2>&1', $output, $exitCode);

        return [$exitCode, implode("\n", $output)];
    }
}
