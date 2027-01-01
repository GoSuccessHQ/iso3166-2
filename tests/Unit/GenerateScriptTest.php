<?php

declare(strict_types=1);

namespace GoSuccess\Iso3166\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Runs a copy of tools/generate.php on the fixtures, without network.
 */
final class GenerateScriptTest extends TestCase
{
    use TemporaryDirectory;

    #[Test]
    public function itWritesTheDataFiles(): void
    {
        $this->prepareGenerator();
        mkdir($this->directory . '/data/names', recursive: true);

        [$exitCode, $output] = $this->php([$this->directory . '/tools/generate.php']);

        self::assertSame(0, $exitCode, $output);
        self::assertStringContainsString('Wrote data/names/de.php', $output);
        self::assertFileExists($this->directory . '/data/names/de.php');
    }

    #[Test]
    public function itFailsWhenADataFileCannotBeWritten(): void
    {
        $this->prepareGenerator();
        // A directory in place of the file: fails for every user, unlike missing permissions.
        mkdir($this->directory . '/data/names/de.php', recursive: true);

        [$exitCode, $output] = $this->php([$this->directory . '/tools/generate.php']);

        self::assertSame(1, $exitCode, $output);
        self::assertStringContainsString('Could not write data/names/de.php', $output);
        self::assertStringNotContainsString('Wrote data/names/de.php', $output);
    }

    #[Test]
    public function itTakesTheCldrNameForASkippedTranslation(): void
    {
        $this->prepareGenerator(['DE-BY']);
        mkdir($this->directory . '/data/names', recursive: true);

        [$exitCode, $output] = $this->php([$this->directory . '/tools/generate.php']);

        self::assertSame(0, $exitCode, $output);
        $names = require $this->directory . '/data/names/de.php';
        self::assertIsArray($names);
        self::assertSame('Bayern (CLDR)', $names['DE-BY']);
        self::assertSame('Saint George', $names['AG-03']);
    }

    /**
     * @param list<string> $skippedTranslations
     */
    private function prepareGenerator(array $skippedTranslations = []): void
    {
        $this->copyPackage(['tools'], $this->directory);
        $fixtures = \dirname(__DIR__) . '/Fixtures/';
        $file = static fn(string $name): array => [
            'url' => 'file://' . $fixtures . $name,
            'sha256' => hash_file('sha256', $fixtures . $name),
        ];
        $sources = [
            'iso-codes' => [
                'version' => 'test',
                'files' => ['iso_3166-2.json' => $file('iso_3166-2.json'), 'de.po' => $file('de.po')],
                'skip' => $skippedTranslations,
            ],
            'cldr' => [
                'version' => 'test',
                'files' => ['de.xml' => $file('de.xml'), 'en.xml' => $file('en.xml')],
            ],
        ];
        file_put_contents($this->directory . '/tools/sources.php', '<?php return ' . var_export($sources, true) . ';');
    }
}
