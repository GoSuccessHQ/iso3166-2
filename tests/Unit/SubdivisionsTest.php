<?php

declare(strict_types=1);

namespace GoSuccess\Iso3166\Tests\Unit;

use GoSuccess\Iso3166\Subdivision;
use GoSuccess\Iso3166\Subdivisions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class SubdivisionsTest extends TestCase
{
    #[Test]
    public function itShipsEnglishAndGerman(): void
    {
        self::assertSame(['de', 'en'], Subdivisions::supportedLocales());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function locales(): iterable
    {
        yield 'language' => ['de', 'de'];
        yield 'POSIX locale' => ['de_DE', 'de'];
        yield 'BCP 47 tag' => ['de-AT', 'de'];
        yield 'upper case' => ['DE', 'de'];
        yield 'English' => ['en_US', 'en'];
        yield 'unknown language' => ['fr_FR', 'en'];
        yield 'empty' => ['', 'en'];
    }

    #[Test]
    #[DataProvider('locales')]
    public function itResolvesTheLanguageOfALocale(string $locale, string $expected): void
    {
        self::assertSame($expected, new Subdivisions($locale)->locale());
    }

    #[Test]
    public function itListsTheGermanStatesInGerman(): void
    {
        $states = new Subdivisions('de_DE')->forCountry('de');

        self::assertCount(16, $states);
        self::assertSame('DE-BB', $states[0]->code);

        $bavaria = array_values(array_filter($states, static fn(Subdivision $s): bool => $s->code === 'DE-BY'))[0];
        self::assertEquals(new Subdivision('DE-BY', 'DE', 'BY', 'Bayern', 'Land', null), $bavaria);
    }

    #[Test]
    public function itNamesSubdivisionsPerLanguage(): void
    {
        self::assertSame('Kalifornien', new Subdivisions('de')->get('US-CA')?->name);
        self::assertSame('California', new Subdivisions('en')->get('us-ca')?->name);
        self::assertSame('Bavaria', new Subdivisions('en')->get('DE-BY')?->name);
        self::assertSame('Bayern', new Subdivisions('de')->get('DE-BY')?->name);
    }

    #[Test]
    public function itKeepsTheIsoNameWhereCldrUsesAKeyForAnotherSubdivision(): void
    {
        $english = new Subdivisions('en');

        self::assertSame('Qom', $english->get('IR-25')?->name);
        self::assertSame('Gīlān', $english->get('IR-01')?->name);
        self::assertSame('Guelmim-Oued Noun (EH-partial)', $english->get('MA-10')?->name);
        self::assertSame('Omoro', $english->get('UG-331')?->name);
    }

    #[Test]
    public function noNameContainsAMarkerOfCldr(): void
    {
        self::assertSame('Île-de-France', new Subdivisions('en')->get('FR-IDF')?->name);

        foreach (Subdivisions::supportedLocales() as $locale) {
            foreach (new Subdivisions($locale)->all() as $subdivision) {
                self::assertDoesNotMatchRegularExpression('/[¹²³⁴-⁹]/u', $subdivision->name, "{$locale}: {$subdivision->code}");
            }
        }
    }

    #[Test]
    public function itNamesTheProvinceOfNavarraNotTheCommunity(): void
    {
        $german = new Subdivisions('de');

        self::assertSame('Navarra', $german->get('ES-NA')?->name);
        self::assertSame('Autonome Gemeinschaft Navarra', $german->get('ES-NC')?->name);
    }

    #[Test]
    public function itDoesNotSwapACityAndItsCountyOrADistrictAndItsDivision(): void
    {
        $english = new Subdivisions('en');

        self::assertSame('Chiayi', $english->get('TW-CYI')?->name);
        self::assertSame('Chiayi', $english->get('TW-CYQ')?->name);
        self::assertSame('Barishal', $english->get('BD-06')?->name);
        self::assertSame('Barishal', $english->get('BD-A')?->name);
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function namesThatAreWrongInTheirSource(): iterable
    {
        yield 'Vitebsk, not Brest' => ['de', 'BY-VI', 'Woblast Wizebsk'];
        yield 'Ailinglaplap, not Ailinginae' => ['de', 'MH-ALL', 'Ailinglapalap'];
        yield 'South Banat, not South Bačka' => ['de', 'RS-04', 'Okrug Južni Banat'];
        yield 'Peterborough, cut off' => ['en', 'GB-PTE', 'Peterborough'];
        yield 'Marlborough, cut off' => ['en', 'NZ-MBH', 'Marlborough'];
        yield 'Troms og Finnmark, not English' => ['en', 'NO-54', 'Troms og Finnmark'];
    }

    #[Test]
    #[DataProvider('namesThatAreWrongInTheirSource')]
    public function itReplacesNamesThatAreWrongInTheirSource(string $locale, string $code, string $name): void
    {
        self::assertSame($name, new Subdivisions($locale)->get($code)?->name);
    }

    #[Test]
    public function itCarriesTheParent(): void
    {
        $ain = new Subdivisions()->get('FR-01');

        self::assertNotNull($ain);
        self::assertSame('FR-ARA', $ain->parentCode);
        self::assertSame('01', $ain->localCode);
        self::assertTrue(new Subdivisions()->has($ain->parentCode));
    }

    #[Test]
    public function itReturnsNothingForUnknownCodes(): void
    {
        $subdivisions = new Subdivisions();

        self::assertSame([], $subdivisions->forCountry('XX'));
        self::assertSame([], $subdivisions->forCountry(''));
        self::assertNull($subdivisions->get('DE-XX'));
        self::assertNull($subdivisions->get(''));
        self::assertFalse($subdivisions->has('DE'));
    }

    #[Test]
    public function everySubdivisionHasANameInEveryLanguageAndAKnownParent(): void
    {
        $english = new Subdivisions('en')->all();

        self::assertGreaterThan(5000, \count($english));

        foreach (Subdivisions::supportedLocales() as $locale) {
            $subdivisions = new Subdivisions($locale);

            foreach ($subdivisions->all() as $subdivision) {
                self::assertNotSame($subdivision->code, $subdivision->name, "{$locale}: {$subdivision->code}");
                self::assertSame($subdivision->countryCode . '-' . $subdivision->localCode, $subdivision->code);
                self::assertTrue($subdivision->parentCode === null || $subdivisions->has($subdivision->parentCode));
            }
        }
    }

    #[Test]
    public function countriesAreSortedAndHaveSubdivisions(): void
    {
        $subdivisions = new Subdivisions();
        $countries = $subdivisions->countries();
        $sorted = $countries;
        sort($sorted);

        self::assertSame($sorted, $countries);
        self::assertContains('DE', $countries);

        foreach ($countries as $country) {
            self::assertNotSame([], $subdivisions->forCountry($country));
        }
    }
}
