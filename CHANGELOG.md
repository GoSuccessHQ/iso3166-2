# Changelog

## Unreleased

### Fixed

- `Subdivisions` no longer falls back to English when the package is in a PHAR
  or below a directory with brackets in its name (#4).
- `tools/generate.php` stops with an error when it cannot write a data file;
  before, it reported success (#5).
