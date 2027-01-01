<?php

declare(strict_types=1);

namespace GoSuccess\Iso3166\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Loads a copy of the package from another place, in its own process.
 */
final class InstallLocationTest extends TestCase
{
    use TemporaryDirectory;

    private const string PRINT_RESULT = <<<'PHP'
        require $argv[1] . '/src/Subdivision.php';
        require $argv[1] . '/src/Subdivisions.php';
        $german = new GoSuccess\Iso3166\Subdivisions('de_DE');
        echo implode(',', $german::supportedLocales()), ' ', $german->locale(), ' ', $german->get('DE-BY')?->name;
        PHP;

    #[Test]
    public function itFindsTheLanguagesBelowADirectoryWithBrackets(): void
    {
        $package = $this->directory . '/app[1]';
        $this->copyPackage(['src', 'data'], $package);

        self::assertSame([0, 'de,en de Bayern'], $this->php(['-r', self::PRINT_RESULT, $package]));
    }

    #[Test]
    public function itFindsTheLanguagesInAPhar(): void
    {
        $this->copyPackage(['src', 'data'], $this->directory . '/package');
        $phar = $this->directory . '/package.phar';
        $build = 'new Phar($argv[1])->buildFromDirectory($argv[2]);';

        self::assertSame([0, ''], $this->php(['-d', 'phar.readonly=0', '-r', $build, $phar, $this->directory . '/package']));
        self::assertSame([0, 'de,en de Bayern'], $this->php(['-r', self::PRINT_RESULT, 'phar://' . $phar]));
    }
}
