# bs-date-converter

Lightweight AD (Gregorian) to Bikram Sambat (BS) date conversion for PHP.
No dependencies, no framework coupling - a single class you can install
via Composer in any PHP project.

Covers BS 2075-2084 (AD ~2018-04-14 to ~2028-04-12). The days-per-month
table was verified against hamropatro.com. Extend `DAYS` in
`src/BsDate.php` (using the same cross-check method, see the class
docblock) if you need a wider range.

## Install

This package isn't published on Packagist yet, so install it as a path
or VCS repository from the consuming project's `composer.json`:

```jsonc
{
    "repositories": [
        { "type": "path", "url": "../bs-date-converter" }
    ],
    "require": {
        "hexaamcs/bs-date-converter": "@dev"
    }
}
```

Then:

```bash
composer install
```

## Usage

```php
use Hexaamcs\BsDateConverter\BsDate;

// AD -> BS
$bs = BsDate::fromAd('2026-09-01'); // ['year' => 2083, 'month' => ..., 'day' => ...]

// BS -> AD
$ad = BsDate::toAd(2083, 5, 16); // DateTime

// Bilingual display string
echo BsDate::formatBilingual('2026-09-01');

// Bounds + calendar data, e.g. for a client-side date picker
BsDate::minYear();
BsDate::maxYear();
BsDate::daysInMonth(2083, 5);
BsDate::daysTable(); // full year => [days-per-month] map, e.g. for json_encode()
BsDate::MONTHS_EN;   // ['Baisakh', 'Jestha', ...]
BsDate::MONTHS_NP;   // list of Nepali month names
```

## Why not an existing library?

Most existing PHP/JS BS converters cover BS 2000-2090 but had a few
years' worth of transcription drift when spot-checked against
hamropatro.com. This package intentionally covers a narrower, actively
verified range instead of a wide, unverified one - extend it deliberately
rather than trusting it far outside 2075-2084.

## License

MIT
