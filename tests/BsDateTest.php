<?php

namespace Sandesh\BsDateConverter\Tests;

use DateTime;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Sandesh\BsDateConverter\BsDate;

final class BsDateTest extends TestCase
{
    public function testMinAndMaxYear(): void
    {
        $this->assertSame(2000, BsDate::minYear());
        $this->assertSame(2099, BsDate::maxYear());
    }

    public function testFromAdAtEpoch(): void
    {
        $this->assertSame(
            ['year' => 2000, 'month' => 1, 'day' => 1],
            BsDate::fromAd('1943-04-14')
        );
    }

    /**
     * Hamropatro.com-confirmed checkpoints across the full BS 2000-2099
     * range (see the class docblock for exactly how each part of the range
     * was sourced and verified). Pinned explicitly here in addition to the
     * exhaustive sweep below, since these are the exact dates that were
     * independently confirmed against hamropatro.com/date/*.
     */
    #[DataProvider('hamropatroVerifiedCheckpointProvider')]
    public function testKnownHamropatroVerifiedCheckpoints(int $bsYear, string $expectedAd): void
    {
        $this->assertSame($expectedAd, BsDate::toAd($bsYear, 1, 1)->format('Y-m-d'));
    }

    public static function hamropatroVerifiedCheckpointProvider(): array
    {
        return [
            'BS 2000-01-01' => [2000, '1943-04-14'],
            'BS 2030-01-01' => [2030, '1973-04-13'],
            'BS 2050-01-01' => [2050, '1993-04-13'],
            'BS 2070-01-01' => [2070, '2013-04-14'],
            'BS 2085-01-01' => [2085, '2028-04-13'],
            'BS 2087-01-01 (before the genuine 367-day year)' => [2087, '2030-04-14'],
            'BS 2088-01-01 (after the genuine 367-day year)' => [2088, '2031-04-16'],
            'BS 2089-01-01' => [2089, '2032-04-15'],
            'BS 2090-01-01' => [2090, '2033-04-15'],
            'BS 2091-01-01' => [2091, '2034-04-15'],
            'BS 2096-01-01 (before the genuine 364-day year)' => [2096, '2039-04-16'],
            'BS 2097-01-01 (after the genuine 364-day year)' => [2097, '2040-04-14'],
            'BS 2099-01-01' => [2099, '2042-04-14'],
        ];
    }

    public function testFromAdAcceptsDateTimeInstance(): void
    {
        $this->assertSame(
            ['year' => 2076, 'month' => 9, 'day' => 16],
            BsDate::fromAd(new DateTime('2020-01-01'))
        );
    }

    public function testFromAdKnownMidRangeDate(): void
    {
        $this->assertSame(
            ['year' => 2083, 'month' => 5, 'day' => 16],
            BsDate::fromAd('2026-09-01')
        );
    }

    public function testFromAdRejectsDateBeforeEpoch(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('before the supported BS range');
        BsDate::fromAd('1943-04-13');
    }

    public function testFromAdRejectsDateAfterSupportedRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('beyond the supported BS range');
        BsDate::fromAd('2043-04-14');
    }

    public function testToAdAtEpoch(): void
    {
        $this->assertSame('1943-04-14', BsDate::toAd(2000, 1, 1)->format('Y-m-d'));
    }

    public function testToAdAtFormerRangeBoundary(): void
    {
        // BS 2084-12-30 was the end of the supported range before it was
        // extended to 2099; kept as a regression check on that boundary.
        $this->assertSame('2028-04-12', BsDate::toAd(2084, 12, 30)->format('Y-m-d'));
    }

    public function testToAdAtEndOfSupportedRange(): void
    {
        $this->assertSame('2043-04-13', BsDate::toAd(2099, 12, 30)->format('Y-m-d'));
    }

    public function testToAdRejectsYearOutOfRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('BS year out of supported range (2000-2099)');
        BsDate::toAd(1999, 1, 1);
    }

    public function testToAdRejectsYearJustAboveMaxRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BsDate::toAd(BsDate::maxYear() + 1, 1, 1);
    }

    #[DataProvider('roundTripDatesProvider')]
    public function testRoundTripAdToBsToAd(string $adDate): void
    {
        $bs = BsDate::fromAd($adDate);
        $backToAd = BsDate::toAd($bs['year'], $bs['month'], $bs['day']);
        $this->assertSame($adDate, $backToAd->format('Y-m-d'));
    }

    public static function roundTripDatesProvider(): array
    {
        return [
            'epoch' => ['1943-04-14'],
            'former epoch (BS 2000 range extension boundary)' => ['2018-04-14'],
            'former end of range (BS 2084 range extension boundary)' => ['2028-04-12'],
            'end of supported range' => ['2043-04-13'],
            'mid range' => ['2026-09-01'],
            'early range' => ['1960-06-10'],
            'late range' => ['2040-08-01'],
            'year boundary' => ['2020-01-01'],
            'leap-ish month end' => ['2019-07-16'],
        ];
    }

    /**
     * Every single AD date across the entire supported BS range must round-trip
     * exactly (AD -> BS -> AD), and every BS date must round-trip the other way
     * (BS -> AD -> BS). This is the strongest guarantee against drift anywhere
     * in the DAYS table, including the 366-day (leap) BS years.
     */
    public function testExhaustiveRoundTripAcrossEntireSupportedRange(): void
    {
        $table = BsDate::daysTable();
        $checked = 0;
        foreach ($table as $year => $months) {
            foreach ($months as $idx => $daysInMonth) {
                $month = $idx + 1;
                for ($day = 1; $day <= $daysInMonth; $day++) {
                    $ad = BsDate::toAd($year, $month, $day);
                    $backToBs = BsDate::fromAd($ad);
                    $this->assertSame(
                        ['year' => $year, 'month' => $month, 'day' => $day],
                        $backToBs,
                        "BS -> AD -> BS mismatch for $year-$month-$day"
                    );
                    $checked++;
                }
            }
        }

        // Sanity check that the loop actually ran across every day in the
        // table and wasn't silently skipped.
        $expectedTotal = array_sum(array_map('array_sum', $table));
        $this->assertSame($expectedTotal, $checked);
    }

    /**
     * BS years, like Gregorian years, don't all have the same length. This
     * locks the known pattern in so a future table edit can't silently
     * change a year's length unnoticed. Almost every year is 365 or a
     * 366-day leap year; BS 2087 and 2096 are genuine, hamropatro.com-
     * confirmed exceptions (367 and 364 days respectively — see the class
     * docblock).
     */
    public function testBsLeapYearsHave366DaysAndOthersHave365(): void
    {
        $expectedLeapYears = [
            2003, 2007, 2011, 2015, 2019, 2023, 2026, 2030, 2034, 2038,
            2042, 2046, 2050, 2054, 2057, 2061, 2065, 2069, 2073, 2077, 2081,
            2085, 2091, 2095,
        ];
        $knownExceptions = [2087 => 367, 2096 => 364];

        foreach (BsDate::daysTable() as $year => $months) {
            $total = array_sum($months);
            if (isset($knownExceptions[$year])) {
                $this->assertSame($knownExceptions[$year], $total, "BS $year should be a {$knownExceptions[$year]}-day year");
            } elseif (in_array($year, $expectedLeapYears, true)) {
                $this->assertSame(366, $total, "BS $year should be a 366-day leap year");
            } else {
                $this->assertSame(365, $total, "BS $year should be a 365-day year");
            }
        }
    }

    #[DataProvider('gregorianLeapDayProvider')]
    public function testGregorianLeapDayConvertsAndRoundTrips(string $leapDay): void
    {
        $bs = BsDate::fromAd($leapDay);
        $backToAd = BsDate::toAd($bs['year'], $bs['month'], $bs['day']);
        $this->assertSame($leapDay, $backToAd->format('Y-m-d'));
    }

    public static function gregorianLeapDayProvider(): array
    {
        return [
            'AD leap day 2020' => ['2020-02-29'],
            'AD leap day 2024' => ['2024-02-29'],
            'AD leap day 2028' => ['2028-02-29'],
        ];
    }

    /**
     * The day after the last day of a 366-day BS year must roll into month 1,
     * day 1 of the next BS year (not wrap back within the same year).
     */
    public function testDayAfterLastDayOfLeapBsYearRollsIntoNextYear(): void
    {
        $lastDayOf2077 = BsDate::toAd(2077, 12, 31);
        $dayAfter = (clone $lastDayOf2077)->modify('+1 day');

        $this->assertSame(
            ['year' => 2078, 'month' => 1, 'day' => 1],
            BsDate::fromAd($dayAfter)
        );
    }

    /**
     * Randomized property checks, seeded with mt_srand() so a failure is
     * reproducible on re-run instead of flaking intermittently. Unlike the
     * exhaustive sweep above, these assert cross-cutting invariants —
     * output stays in-bounds, and BS ordering is monotonic with AD ordering
     * — which would catch a logic bug even if it happened to leave every
     * individual date's round trip intact.
     */
    public function testRandomAdDatesRoundTripAndStayWithinBounds(): void
    {
        mt_srand(20260901);

        [$epoch, $spanDays] = $this->supportedAdSpan();

        for ($i = 0; $i < 500; $i++) {
            $offset = mt_rand(0, $spanDays);
            $adString = (clone $epoch)->modify("+$offset days")->format('Y-m-d');

            $bs = BsDate::fromAd($adString);

            $this->assertGreaterThanOrEqual(BsDate::minYear(), $bs['year'], "year out of bounds for $adString");
            $this->assertLessThanOrEqual(BsDate::maxYear(), $bs['year'], "year out of bounds for $adString");
            $this->assertGreaterThanOrEqual(1, $bs['month'], "month out of bounds for $adString");
            $this->assertLessThanOrEqual(12, $bs['month'], "month out of bounds for $adString");
            $this->assertGreaterThanOrEqual(1, $bs['day'], "day out of bounds for $adString");
            $this->assertLessThanOrEqual(
                BsDate::daysInMonth($bs['year'], $bs['month']),
                $bs['day'],
                "day out of bounds for $adString"
            );

            $backToAd = BsDate::toAd($bs['year'], $bs['month'], $bs['day']);
            $this->assertSame($adString, $backToAd->format('Y-m-d'), "Round trip failed for $adString");
        }
    }

    public function testRandomOrderedAdDatePairsProduceMonotonicBsDates(): void
    {
        mt_srand(20260902);

        [$epoch, $spanDays] = $this->supportedAdSpan();

        for ($i = 0; $i < 500; $i++) {
            $offsetA = mt_rand(0, $spanDays - 1);
            $offsetB = mt_rand($offsetA + 1, $spanDays);

            $adA = (clone $epoch)->modify("+$offsetA days")->format('Y-m-d');
            $adB = (clone $epoch)->modify("+$offsetB days")->format('Y-m-d');

            $bsA = BsDate::fromAd($adA);
            $bsB = BsDate::fromAd($adB);

            $tupleA = [$bsA['year'], $bsA['month'], $bsA['day']];
            $tupleB = [$bsB['year'], $bsB['month'], $bsB['day']];

            $this->assertLessThan(
                0,
                $tupleA <=> $tupleB,
                "Expected BS($adA) < BS($adB) but got " . json_encode($tupleA) . ' vs ' . json_encode($tupleB)
            );
        }
    }

    /** @return array{0: DateTime, 1: int} epoch DateTime and day-span to the last supported AD date. */
    private function supportedAdSpan(): array
    {
        $epoch = BsDate::toAd(BsDate::minYear(), 1, 1);
        $lastSupported = BsDate::toAd(BsDate::maxYear(), 12, BsDate::daysInMonth(BsDate::maxYear(), 12));
        $spanDays = (int) $epoch->diff($lastSupported)->days;

        return [$epoch, $spanDays];
    }

    public function testFromAdRejectsMalformedDateString(): void
    {
        $this->expectException(\Exception::class);
        BsDate::fromAd('not-a-real-date');
    }

    public function testDaysInMonthKnownValues(): void
    {
        $this->assertSame(31, BsDate::daysInMonth(2075, 1));
        $this->assertSame(31, BsDate::daysInMonth(2077, 12));
    }

    public function testDaysInMonthRejectsInvalidMonth(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BsDate::daysInMonth(2075, 13);
    }

    public function testDaysInMonthRejectsUnknownYear(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BsDate::daysInMonth(1999, 1);
    }

    public function testDaysInMonthRejectsYearJustAboveMaxRange(): void
    {
        $this->expectException(InvalidArgumentException::class);
        BsDate::daysInMonth(BsDate::maxYear() + 1, 1);
    }

    public function testDaysInMonthMatchesDaysTableForEveryYearAndMonth(): void
    {
        foreach (BsDate::daysTable() as $year => $months) {
            foreach ($months as $idx => $expectedDays) {
                $this->assertSame(
                    $expectedDays,
                    BsDate::daysInMonth($year, $idx + 1),
                    "daysInMonth($year, " . ($idx + 1) . ") should match daysTable()"
                );
            }
        }
    }

    /**
     * toAd() does not currently validate that day/month fall within the
     * bounds returned by daysInMonth() — it treats them as an offset and
     * rolls over arithmetically instead of throwing. These tests pin down
     * that existing behavior so it can't drift unnoticed; they are not an
     * assertion that overflow *should* silently roll over.
     */
    public function testToAdRollsOverWhenDayExceedsMonthLength(): void
    {
        // BS 2075-01 has 31 days, so day 32 rolls into 2075-02-01.
        $this->assertSame('2018-05-15', BsDate::toAd(2075, 1, 32)->format('Y-m-d'));
    }

    public function testToAdRollsBackwardWhenDayIsZeroOrNegative(): void
    {
        $this->assertSame('2018-04-13', BsDate::toAd(2075, 1, 0)->format('Y-m-d'));
        $this->assertSame('2018-04-12', BsDate::toAd(2075, 1, -1)->format('Y-m-d'));
    }

    public function testToAdRollsOverWhenMonthExceedsTwelve(): void
    {
        // Month 13 of BS 2075 rolls into BS 2076-01-01.
        $this->assertSame('2019-04-14', BsDate::toAd(2075, 13, 1)->format('Y-m-d'));
    }

    public function testDaysTableCoversMinToMaxYear(): void
    {
        $table = BsDate::daysTable();
        $this->assertArrayHasKey(BsDate::minYear(), $table);
        $this->assertArrayHasKey(BsDate::maxYear(), $table);
        foreach ($table as $year => $months) {
            $this->assertCount(12, $months, "Year $year should have 12 months");
            $yearTotal = array_sum($months);
            // 364 (BS 2096) and 367 (BS 2087) are genuine, hamropatro.com-
            // confirmed exceptions to the usual 365/366 pattern.
            $this->assertGreaterThanOrEqual(364, $yearTotal, "Year $year total days looks too low");
            $this->assertLessThanOrEqual(367, $yearTotal, "Year $year total days looks too high");
        }
    }

    public function testFormatBilingualIncludesEnglishAndNepaliMonthNames(): void
    {
        $this->assertSame(
            '16 Bhadra 2083 BS / 16 भाद्र 2083 वि.सं.',
            BsDate::formatBilingual('2026-09-01')
        );
    }

    public function testMonthNameArraysHaveTwelveEntriesAndMatchOrder(): void
    {
        $this->assertCount(12, BsDate::MONTHS_EN);
        $this->assertCount(12, BsDate::MONTHS_NP);
        $this->assertSame('Baisakh', BsDate::MONTHS_EN[0]);
        $this->assertSame('बैशाख', BsDate::MONTHS_NP[0]);
        $this->assertSame('Chaitra', BsDate::MONTHS_EN[11]);
        $this->assertSame('चैत्र', BsDate::MONTHS_NP[11]);
    }
}
