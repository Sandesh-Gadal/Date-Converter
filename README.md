# bs-date-converter

Lightweight AD (Gregorian) &lt;-&gt; Bikram Sambat (BS) date conversion for PHP.
No dependencies, no framework coupling - a single class you can install
via Composer in any PHP project.

Covers **BS 2000-2099** (AD ~1943-04-14 to ~2043-04-13). Every year in
this range has been cross-checked against hamropatro.com (see
[How it works](#how-it-works) below) - this isn't a formula-generated
calendar, it's a verified lookup table.

## Requirements

- PHP 7.4 or later
- No other runtime dependencies

## Install

This package isn't published on Packagist yet, so install it as a local
path repository from the consuming project's `composer.json`. Point
`url` at wherever you place this package relative to your project (the
example below assumes it sits next to your project directory):

```jsonc
{
    "repositories": [
        { "type": "path", "url": "../bs-date-converter" }
    ],
    "require": {
        "sandesh/bs-date-converter": "@dev"
    }
}
```

Then run:

```bash
composer install
```

Composer will symlink the package into `vendor/sandesh/bs-date-converter`
and register its autoloader - no further setup needed.

## Quick start

```php
require __DIR__ . '/vendor/autoload.php';

use Sandesh\BsDateConverter\BsDate;

// AD -> BS
$bs = BsDate::fromAd('2026-09-01');
// ['year' => 2083, 'month' => 5, 'day' => 16]

// BS -> AD
$ad = BsDate::toAd(2083, 5, 16); // returns a DateTime instance
echo $ad->format('Y-m-d'); // 2026-09-01
```

## How to implement it in your project

1. Require the package as shown in [Install](#install) and run
   `composer install`.
2. `use Sandesh\BsDateConverter\BsDate;` wherever you need a conversion.
3. **Always wrap calls in a try/catch** for `InvalidArgumentException` -
   `fromAd()` and `toAd()` throw when the date falls outside the
   supported BS 2000-2099 range (see [Error handling](#error-handling)).
4. If BS year/month/day come from separate form fields (a date picker,
   an MIS entry form, etc.), validate the day against
   `BsDate::daysInMonth($year, $month)` **before** calling `toAd()`.
   `toAd()` does not itself reject an out-of-range day or month - it
   treats them as a numeric offset and rolls over into a different date
   instead of throwing (e.g. `toAd(2083, 1, 99)` silently returns a date
   well past Baisakh, not an error).
5. For a client-side date picker, send `BsDate::daysTable()` (or a
   per-year slice of it) to the frontend via `json_encode()` so the UI
   knows how many days to render for each BS month without another
   round trip.

## API reference

| Method | Signature | Returns |
|---|---|---|
| `fromAd` | `fromAd(string\|DateTimeInterface $adDate): array` | `['year' => int, 'month' => int, 'day' => int]` (month is 1-12) |
| `toAd` | `toAd(int $year, int $month, int $day): DateTime` | The equivalent Gregorian date |
| `formatBilingual` | `formatBilingual(string\|DateTimeInterface $adDate): string` | e.g. `"16 Bhadra 2083 BS / १६ भाद्र २०८३ वि.सं."`-style bilingual string |
| `daysInMonth` | `daysInMonth(int $year, int $month): int` | Number of days in that BS month |
| `daysTable` | `daysTable(): array` | Full `[year => [12 month lengths]]` map |
| `minYear` / `maxYear` | `(): int` | Supported BS range bounds (currently 2000 / 2099) |
| `MONTHS_EN` / `MONTHS_NP` | class constants | Ordered lists of English / Nepali month names (Baisakh...Chaitra) |

```php
BsDate::daysInMonth(2083, 5);   // 32
BsDate::minYear();              // 2000
BsDate::maxYear();              // 2099
BsDate::MONTHS_EN;               // ['Baisakh', 'Jestha', ...]
BsDate::MONTHS_NP;               // ['बैशाख', 'जेठ', ...]
BsDate::daysTable();             // [2000 => [30,32,...], 2001 => [...], ...]
```

## Error handling

Both `fromAd()` and `toAd()` throw `InvalidArgumentException` when a date
falls outside the supported range:

```php
try {
    $bs = BsDate::fromAd('1900-01-01'); // before BS 2000
} catch (\InvalidArgumentException $e) {
    // "Date is before the supported BS range (AD 1943-04-14)."
}

try {
    $ad = BsDate::toAd(2100, 1, 1); // beyond BS 2099
} catch (\InvalidArgumentException $e) {
    // "BS year out of supported range (2000-2099)."
}
```

`daysInMonth()` throws the same way for a year outside range or a month
outside 1-12.

## How it works

BS (Bikram Sambat) month lengths aren't computable by a formula the way
Gregorian leap years are - they follow a lunar-solar calendar whose
month lengths come from astronomical calculation, so there's no
substitute for a verified lookup table. `BsDate` stores that table as a
`year => [12 month-lengths]` map (`DAYS` in `src/BsDate.php`) and does
plain day-counting arithmetic against a fixed epoch (BS 2000-01-01 = AD
1943-04-14):

- **`fromAd()`** counts the number of days between the epoch and the
  given AD date, then walks the `DAYS` table year by year and month by
  month, subtracting each year's/month's total until the remaining
  count lands inside a single BS month.
- **`toAd()`** does the reverse: sums up every full year and month
  before the target BS date to get a day offset from the epoch, then
  adds that many days to the epoch AD date.

Every year in the table was independently verified against
hamropatro.com (Nepal's most widely used calendar reference) rather than
trusted from a single source outright:

- **BS 2075-2084**: hand-verified by fetching the Gregorian date of the
  1st of every month directly from `hamropatro.com/date/{y}-{m}-1` and
  deriving month lengths from the gaps between consecutive month-starts.
- **BS 2000-2074**: sourced from a popular open-source npm package, then
  cross-checked - all 108 data points in its overlap with the
  hand-verified 2075-2083 range matched exactly, the one mismatch found
  (BS 2084 Chaitra) was resolved in favor of the hand-verified value via
  a direct hamropatro.com fetch, and 8 more decade-spaced checkpoints
  (BS 2000, 2010, ... 2070) were independently confirmed the same way.
- **BS 2085-2099**: scraped directly from hamropatro.com's own month
  calendar-grid pages (one fetch per month, 180 total, every day
  counted directly from the page rather than inferred), then
  cross-checked against 10 more independent hamropatro.com lookups
  spanning the full range.

Full sourcing detail and every checkpoint used lives in the `BsDate`
class docblock in `src/BsDate.php`.

**Known calendar irregularities** (confirmed real, not data-entry bugs):
BS 2087 is a genuine 367-day year and BS 2096 a genuine 364-day year -
both are exactly what hamropatro.com shows and are pinned down by tests
bracketing them on both sides.

## Testing

The package ships a full PHPUnit test suite (53 tests, 45k+ assertions)
covering an exhaustive round-trip of every single date in the supported
range, the hamropatro.com-verified checkpoints, leap/irregular-year
lengths, boundary and error-handling cases, and randomized property
checks. Install dev dependencies and run:

```bash
composer install
vendor/bin/phpunit
```

## Extending the range

To support BS years beyond 2099, add more entries to the `DAYS` table in
`src/BsDate.php` using the same hamropatro.com cross-check method
described above - don't just paste in another library's table without
independently verifying it first; see the class docblock for exactly
how each existing range was checked.

## Why not an existing library?

Most existing PHP/JS BS converters cover BS 2000-2090 but had a few
years' worth of transcription drift when spot-checked against
hamropatro.com. This package cross-checks every year it covers against
hamropatro.com directly rather than trusting a third-party table
outright - see the `BsDate` class docblock for the specific checkpoints
verified.

## License

MIT

---

Built by [Sandesh Gadal](https://www.sandeshgadal.com.np), backend and IoT developer in Chitwan, Nepal.
