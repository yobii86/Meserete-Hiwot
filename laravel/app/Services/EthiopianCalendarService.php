<?php

namespace App\Services;

use App\Mz\Support\Dates;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use DateTimeInterface;

/**
 * Centralized Ethiopian Calendar & Clock Service (Amete Mihret, Africa/Addis_Ababa UTC+03:00).
 *
 * Internal database storage remains Gregorian/UTC; all user-facing calendar
 * conversions and DD/MM/YYYY formatting happen through this service.
 */
final class EthiopianCalendarService
{
    public const TIMEZONE = 'Africa/Addis_Ababa';

    public const MONTHS_AM = [
        1 => 'መስከረም',
        2 => 'ጥቅምት',
        3 => 'ኅዳር',
        4 => 'ታኅሣሥ',
        5 => 'ጥር',
        6 => 'የካቲት',
        7 => 'መጋቢት',
        8 => 'ሚያዝያ',
        9 => 'ግንቦት',
        10 => 'ሰኔ',
        11 => 'ሐምሌ',
        12 => 'ነሐሴ',
        13 => 'ጳጉሜ',
    ];

    public const MONTHS_EN = [
        1 => 'Meskerem',
        2 => 'Tikimt',
        3 => 'Hidar',
        4 => 'Tahsas',
        5 => 'Tir',
        6 => 'Yekatit',
        7 => 'Megabit',
        8 => 'Miyazya',
        9 => 'Ginbot',
        10 => 'Sene',
        11 => 'Hamle',
        12 => 'Nehase',
        13 => 'Pagume',
    ];

    /**
     * Exact Gregorian to Ethiopian conversion in Africa/Addis_Ababa.
     */
    public function gregorianToEthiopian(CarbonInterface $gregorian): array
    {
        $date = $gregorian->copy()->setTimezone(self::TIMEZONE)->startOfDay();

        // Ethiopian year begins in September.
        $year = $date->year - 7;

        // Find Ethiopian New Year.
        $newYear = Carbon::create($year + 7, 9, 11, 0, 0, 0, self::TIMEZONE)->startOfDay();

        // Gregorian leap-year adjustment.
        if (($year + 8) % 4 === 0) {
            $newYear = Carbon::create($year + 7, 9, 12, 0, 0, 0, self::TIMEZONE)->startOfDay();
        }

        // If date is before Ethiopian New Year.
        if ($date->lt($newYear)) {
            $year--;

            $newYear = Carbon::create($year + 7, 9, 11, 0, 0, 0, self::TIMEZONE)->startOfDay();

            if (($year + 8) % 4 === 0) {
                $newYear = Carbon::create($year + 7, 9, 12, 0, 0, 0, self::TIMEZONE)->startOfDay();
            }
        }

        $days = (int) $newYear->diffInDays($date, false);

        $month = intdiv($days, 30) + 1;
        $day = ($days % 30) + 1;

        return [
            'year' => $year,
            'month' => $month,
            'day' => $day,
        ];
    }

    /**
     * Exact reverse conversion: Ethiopian (year, month 1..13, day) -> Gregorian Carbon at Addis Ababa midnight.
     */
    public function ethiopianToGregorian(int $year, int $month, int $day): Carbon
    {
        $newYearDay = (($year + 8) % 4 === 0) ? 12 : 11;
        $newYear = Carbon::create($year + 7, 9, $newYearDay, 0, 0, 0, self::TIMEZONE)->startOfDay();

        $offset = (($month - 1) * 30) + ($day - 1);

        return $newYear->copy()->addDays($offset)->startOfDay();
    }

    /**
     * Number of days in an Ethiopian month (1..12 => 30, 13 => 6 if next Gregorian year is leap, else 5).
     */
    public function daysInMonth(int $year, int $month): int
    {
        if ($month >= 1 && $month <= 12) {
            return 30;
        }
        return ($year % 4 === 3) ? 6 : 5;
    }

    /**
     * Gregorian [from, to] date range for an Ethiopian year and month (1..13).
     */
    public function monthRange(int $year, int $month): array
    {
        $month = max(1, min(13, $month));
        $days = $this->daysInMonth($year, $month);
        return [
            'year' => $year,
            'month' => $month,
            'days' => $days,
            'from' => $this->ethiopianToGregorian($year, $month, 1)->format('Y-m-d'),
            'to' => $this->ethiopianToGregorian($year, $month, $days)->format('Y-m-d'),
        ];
    }

    /**
     * Normalize any string/DateTimeInterface to Carbon in Africa/Addis_Ababa.
     * Date-only strings ("YYYY-MM-DD") keep their calendar day without UTC shifting.
     */
    public function toAddisCarbon(string|DateTimeInterface|null $date): ?Carbon
    {
        if ($date === null || $date === '') {
            return null;
        }
        if ($date instanceof CarbonInterface) {
            return Carbon::instance($date)->setTimezone(self::TIMEZONE);
        }
        if ($date instanceof DateTimeInterface) {
            return Carbon::instance($date)->setTimezone(self::TIMEZONE);
        }
        $str = trim((string) $date);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $str)) {
            return Carbon::createFromFormat('Y-m-d', $str, self::TIMEZONE)->startOfDay();
        }
        $u = Dates::of($str);
        return $u ? Carbon::instance($u)->setTimezone(self::TIMEZONE) : null;
    }

    /**
     * Format date as DD/MM/YYYY in Ethiopian calendar (e.g. 02/01/2019).
     */
    public function formatEthiopianDate(string|DateTimeInterface|null $date): string
    {
        $c = $this->toAddisCarbon($date);
        if (! $c) {
            return '—';
        }
        $eth = $this->gregorianToEthiopian($c);
        return sprintf('%02d/%02d/%04d', $eth['day'], $eth['month'], $eth['year']);
    }

    /**
     * Format date + Ethiopian 6-hour clock (e.g. "02/01/2019 · 5:00 ጠዋት").
     */
    public function formatEthiopianDateTime(string|DateTimeInterface|null $date, string $lang = 'am'): string
    {
        $c = $this->toAddisCarbon($date);
        if (! $c) {
            return '—';
        }
        return $this->formatEthiopianDate($c) . ' · ' . $this->formatEthiopianTime($c, $lang);
    }

    /**
     * Format Ethiopian month and year (e.g. "መስከረም 2019" / "Meskerem 2019").
     */
    public function formatEthiopianMonthYear(string|DateTimeInterface|null $date, string $lang = 'am'): string
    {
        $c = $this->toAddisCarbon($date);
        if (! $c) {
            return '—';
        }
        $eth = $this->gregorianToEthiopian($c);
        $names = $lang === 'en' ? self::MONTHS_EN : self::MONTHS_AM;
        return ($names[$eth['month']] ?? (string) $eth['month']) . ' ' . $eth['year'];
    }

    /**
     * Format Ethiopian date range as "DD/MM/YYYY – DD/MM/YYYY".
     */
    public function formatEthiopianDateRange(string|DateTimeInterface|null $start, string|DateTimeInterface|null $end): string
    {
        return $this->formatEthiopianDate($start) . ' – ' . $this->formatEthiopianDate($end);
    }

    /**
     * Ethiopian 12-hour clock in Africa/Addis_Ababa (6 hours behind Western 12-hour clock).
     */
    public function formatEthiopianTime(string|DateTimeInterface|null $dt, string $lang = 'am', bool $withPeriod = true): string
    {
        $c = $this->toAddisCarbon($dt);
        if (! $c) {
            return '—';
        }
        $wHour = (int) $c->format('G');
        $min = $c->format('i');
        $ethHour = ($wHour - 6 + 12) % 12;
        if ($ethHour === 0) {
            $ethHour = 12;
        }
        $clock = $ethHour . ':' . $min;
        if (! $withPeriod) {
            return $clock;
        }
        if ($wHour >= 6 && $wHour < 12) {
            $period = $lang === 'en' ? 'morning' : 'ጠዋት';
        } elseif ($wHour >= 12 && $wHour < 18) {
            $period = $lang === 'en' ? 'afternoon' : 'ከሰዓት';
        } elseif ($wHour >= 18) {
            $period = $lang === 'en' ? 'evening' : 'ምሽት';
        } else {
            $period = $lang === 'en' ? 'night' : 'ሌሊት';
        }
        return $clock . ' ' . $period;
    }
}
