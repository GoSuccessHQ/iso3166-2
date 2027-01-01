# Changelog

## 0.1.1 - 2027-01-01

### Fixed

- `Subdivisions` no longer falls back to English when the package is in a PHAR
  or below a directory with brackets in its name (#4).
- `tools/generate.php` stops with an error when it cannot write a data file;
  before, it reported success (#5).
- Names no longer contain the superscript numbers with which CLDR tells equal
  names apart, for example `Île-de-France` instead of `Île-de-France²` (#2).
  Changed in English: `CI-BS`, `CI-DN`, `CI-LC`, `CI-LG`, `CI-VB`, `CI-ZZ`,
  `EE-663`, `EE-796`, `EE-897`, `EE-899`, `EE-917`, `FR-IDF`, `NP-P4`, `NP-P6`,
  `UG-330`. In German, `ES-NA` is `Navarra`, no longer the name of the
  community `ES-NC`.
- English names of two swapped pairs (#3): `TW-CYI` (city) is `Chiayi` instead
  of `Chiayi County`, like `TW-CYQ` (county); `BD-06` (district) and `BD-A`
  (division) are `Barishal` instead of `Barisal Division` and `Barisal`.
- Names that are wrong in their source (#6). German: `BY-VI` is
  `Woblast Wizebsk` instead of `Brest`, `MH-ALL` is `Ailinglapalap` instead of
  `Ailinginae`, `RS-04` is `Okrug Južni Banat` instead of `Bezirk Južni Bačka`.
  English: `GB-PTE` is `Peterborough` instead of `Peter`, `NZ-MBH` is
  `Marlborough` instead of `Marl`, `NO-54` is `Troms og Finnmark` instead of
  `Tromssan ja Finmarkun`.
