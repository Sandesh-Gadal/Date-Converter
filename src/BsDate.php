<?php

namespace Sandesh\BsDateConverter;

use DateTime;
use DateTimeInterface;
use InvalidArgumentException;

/**
 * AD <-> Bikram Sambat (BS) date conversion.
 *
 * BS 2075-2084 was hand-verified against hamropatro.com (Nepal's most
 * widely used calendar reference): for every month in that range, the
 * Gregorian date of the 1st was fetched directly from
 * hamropatro.com/date/{y}-{m}-1, and each month's length was derived from
 * the gap between consecutive month-starts. This matters because an
 * earlier version of this table (sourced from a popular open-source
 * converter library) was off by 1-2 days for several years when checked
 * against Hamro Patro — small transcription drift that had accumulated
 * over the library's 2000-2090 BS range.
 *
 * BS 2000-2074 was sourced from the subeshb1/Nepali-Date npm package
 * (nepali-date-converter, ~41k downloads/month) and cross-checked before
 * being trusted:
 *  - all 12 months of every year in the 2075-2083 overlap with the
 *    hand-verified range above matched exactly (108/108 data points);
 *  - the one mismatch found, BS 2084 Chaitra, was resolved by fetching
 *    hamropatro.com/date/2085-1-1 directly, which confirmed the
 *    hand-verified value (30 days) over the library's (31 days) — the
 *    hand-verified table above already reflects this;
 *  - 8 decade-spaced checkpoints from BS 2000-01-01 through 2070-01-01
 *    were each independently confirmed against hamropatro.com/date/*.
 *
 * BS 2085-2099 was scraped directly from hamropatro.com's own month-grid
 * pages (hamropatro.com/calendar/{y}/{m}, one fetch per month, 180 total)
 * — each page lists every day of that BS month, so the day count comes
 * straight from counting cells rather than differencing two /date/
 * lookups. This is the same npm package's range that was found to contain
 * errors and was previously excluded; scraping it directly from
 * hamropatro.com instead resolved that. The result was cross-checked
 * against 10 independent hamropatro.com/date/* lookups spanning the full
 * range (BS 2085, 2087, 2088, 2089, 2090, 2091, 2096, 2097, 2099, and
 * 2100-01-01 to confirm the last day of 2099) — all matched exactly. Note
 * BS 2087 is a genuine 367-day year and BS 2096 a genuine 364-day year;
 * both are real per hamropatro.com, confirmed by the checkpoints
 * immediately bracketing them, not scraping artifacts.
 *
 * Range is BS 2000-2099 (AD ~1943-04-14 to ~2043-04-13). Extend the DAYS
 * table (with the same hamropatro.com cross-check method) if a consuming
 * project needs a wider range.
 */
final class BsDate
{
    private const EPOCH_YEAR = 2000;
    private const EPOCH_AD = '1943-04-14';

    public const MONTHS_EN = [
        'Baisakh', 'Jestha', 'Asar', 'Shrawan', 'Bhadra', 'Aswin',
        'Kartik', 'Mangsir', 'Poush', 'Magh', 'Falgun', 'Chaitra',
    ];

    public const MONTHS_NP = [
        'बैशाख', 'जेठ', 'असार', 'श्रावण', 'भाद्र', 'आश्विन',
        'कार्तिक', 'मंसिर', 'पौष', 'माघ', 'फाल्गुण', 'चैत्र',
    ];

    /** Days per month for each BS year. See class docblock for sourcing/verification. */
    private const DAYS = [
        2000 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2001 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2002 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2003 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2004 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2005 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2006 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2007 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2008 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2009 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2010 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2011 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2012 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2013 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2014 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2015 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2016 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2017 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2018 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2019 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2020 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2021 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2022 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2023 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2024 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2025 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2026 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2027 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2028 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2029 => [31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        2030 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2031 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2032 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2033 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2034 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2035 => [30, 32, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2036 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2037 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2038 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2039 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2040 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2041 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2042 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2043 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2044 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2045 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2046 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2047 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2048 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2049 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2050 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2051 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2052 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2053 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2054 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2055 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2056 => [31, 31, 32, 31, 32, 30, 30, 29, 30, 29, 30, 30],
        2057 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2058 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2059 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2060 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2061 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2062 => [30, 32, 31, 32, 31, 31, 29, 30, 29, 30, 29, 31],
        2063 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2064 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2065 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2066 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 29, 31],
        2067 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2068 => [31, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2069 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2070 => [31, 31, 31, 32, 31, 31, 29, 30, 30, 29, 30, 30],
        2071 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2072 => [31, 32, 31, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2073 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 31],
        2074 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2075 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2076 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2077 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2078 => [31, 31, 31, 32, 31, 31, 30, 29, 30, 29, 30, 30],
        2079 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2080 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 29, 30, 30],
        2081 => [31, 32, 31, 32, 31, 30, 30, 30, 29, 30, 29, 31],
        2082 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2083 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 29, 30, 30],
        2084 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2085 => [31, 32, 31, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        2086 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2087 => [31, 31, 32, 31, 31, 31, 30, 30, 30, 30, 30, 30],
        2088 => [30, 31, 32, 32, 30, 31, 30, 30, 29, 30, 30, 30],
        2089 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2090 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2091 => [31, 31, 32, 31, 31, 31, 30, 30, 29, 30, 30, 30],
        2092 => [30, 31, 32, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2093 => [30, 32, 31, 32, 31, 30, 30, 30, 29, 30, 30, 30],
        2094 => [31, 31, 32, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2095 => [31, 31, 32, 31, 31, 31, 30, 29, 30, 30, 30, 30],
        2096 => [30, 31, 32, 32, 31, 30, 30, 29, 30, 29, 30, 30],
        2097 => [31, 32, 31, 31, 31, 30, 30, 30, 29, 30, 30, 30],
        2098 => [31, 31, 32, 31, 31, 31, 29, 30, 29, 30, 29, 31],
        2099 => [31, 31, 32, 31, 31, 31, 30, 29, 29, 30, 30, 30],
    ];

    public static function minYear(): int
    {
        return self::EPOCH_YEAR;
    }

    public static function maxYear(): int
    {
        return max(array_keys(self::DAYS));
    }

    /** Full days-per-month table, for embedding as JSON for a client-side date picker. */
    public static function daysTable(): array
    {
        return self::DAYS;
    }

    public static function daysInMonth(int $year, int $month): int
    {
        if (!isset(self::DAYS[$year]) || $month < 1 || $month > 12) {
            throw new InvalidArgumentException("No data for BS $year-$month.");
        }
        return self::DAYS[$year][$month - 1];
    }

    /**
     * Convert an AD date ('Y-m-d' or DateTime) to BS.
     * @return array{year:int,month:int,day:int} month is 1-12
     */
    public static function fromAd($adDate): array
    {
        $target = $adDate instanceof DateTimeInterface ? $adDate : new DateTime($adDate);
        $target = new DateTime($target->format('Y-m-d'));
        $epoch = new DateTime(self::EPOCH_AD);

        if ($target < $epoch) {
            throw new InvalidArgumentException('Date is before the supported BS range (AD ' . self::EPOCH_AD . ').');
        }

        $daysPassed = (int) $epoch->diff($target)->days + 1;

        $year = self::EPOCH_YEAR;
        while (true) {
            if (!isset(self::DAYS[$year])) {
                throw new InvalidArgumentException('Date is beyond the supported BS range.');
            }
            $yearTotal = array_sum(self::DAYS[$year]);
            if ($daysPassed <= $yearTotal) {
                break;
            }
            $daysPassed -= $yearTotal;
            $year++;
        }

        $month = 0;
        foreach (self::DAYS[$year] as $idx => $monthDays) {
            if ($daysPassed <= $monthDays) {
                $month = $idx + 1;
                break;
            }
            $daysPassed -= $monthDays;
        }

        return ['year' => $year, 'month' => $month, 'day' => $daysPassed];
    }

    /** Convert a BS date to an AD DateTime. */
    public static function toAd(int $year, int $month, int $day): DateTime
    {
        if (!isset(self::DAYS[$year])) {
            throw new InvalidArgumentException('BS year out of supported range (' . self::minYear() . '-' . self::maxYear() . ').');
        }

        $daysPassed = $day;
        for ($y = self::EPOCH_YEAR; $y < $year; $y++) {
            $daysPassed += array_sum(self::DAYS[$y]);
        }
        for ($m = 0; $m < $month - 1; $m++) {
            $daysPassed += self::DAYS[$year][$m];
        }

        $ad = new DateTime(self::EPOCH_AD);
        $ad->modify('+' . ($daysPassed - 1) . ' days');
        return $ad;
    }

    /** Bilingual "DD Month YYYY" string for an AD date. */
    public static function formatBilingual($adDate): string
    {
        $bs = self::fromAd($adDate);
        $en = self::MONTHS_EN[$bs['month'] - 1];
        $np = self::MONTHS_NP[$bs['month'] - 1];
        return sprintf('%d %s %d BS / %d %s %d वि.सं.', $bs['day'], $en, $bs['year'], $bs['day'], $np, $bs['year']);
    }
}
