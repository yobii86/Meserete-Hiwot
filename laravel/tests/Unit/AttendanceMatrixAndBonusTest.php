<?php

namespace Tests\Unit;

use App\Mz\Services\Attendance;
use App\Mz\Support\EthiopianCalendar;
use App\Services\EthiopianCalendarService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceMatrixAndBonusTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('settings', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->text('value')->nullable();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone')->nullable();
            $table->string('member_group')->default('youth_adult');
            $table->unsignedInteger('member_no')->nullable();
            $table->timestamp('deleted_at')->nullable();
        });

        Schema::create('programs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('status')->default('published');
            $table->unsignedBigInteger('category_id')->nullable();
        });

        Schema::create('attendance', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('program_id');
            $table->unsignedBigInteger('user_id');
            $table->date('occurrence_date');
            $table->string('status');
            $table->dateTime('attended_at')->nullable();
            $table->text('notes')->nullable();
            $table->string('via')->nullable();
        });

        DB::table('users')->insert([
            ['id' => 1, 'full_name' => 'Abebe Kebede', 'member_group' => 'youth_adult', 'member_no' => 1],
            ['id' => 2, 'full_name' => 'Sara Tadesse', 'member_group' => 'youth_adult', 'member_no' => 2],
        ]);
        DB::table('programs')->insert(['id' => 10, 'title' => 'Sunday Mezmur', 'status' => 'published']);

        $d1 = EthiopianCalendar::toGregorian(2019, 3, 5)->format('Y-m-d');
        $d2 = EthiopianCalendar::toGregorian(2019, 3, 12)->format('Y-m-d');

        DB::table('attendance')->insert([
            // 08:00 UTC = 11:00 Addis Ababa = 5:00 Ethiopian morning
            ['program_id' => 10, 'user_id' => 1, 'occurrence_date' => $d1, 'status' => 'present', 'attended_at' => $d1 . ' 08:00:00'],
            ['program_id' => 10, 'user_id' => 1, 'occurrence_date' => $d2, 'status' => 'excused', 'attended_at' => null],
            ['program_id' => 10, 'user_id' => 2, 'occurrence_date' => $d1, 'status' => 'absent', 'attended_at' => null],
        ]);
    }

    public function test_ethiopian_calendar_service_conversions_and_round_trip(): void
    {
        $svc = new EthiopianCalendarService();

        // Ethiopian New Year 2019 = 2026-09-11
        $this->assertSame('01/01/2019', $svc->formatEthiopianDate('2026-09-11'));
        // Day before New Year 2019 = Pagume 5, 2018 (5-day Pagume)
        $this->assertSame('05/13/2018', $svc->formatEthiopianDate('2026-09-10'));
        // Pagume 6, 2019 (6-day Pagume before Gregorian leap year 2028) = 2027-09-11
        $this->assertSame('06/13/2019', $svc->formatEthiopianDate('2027-09-11'));
        // Ethiopian New Year 2020 = 2027-09-12
        $this->assertSame('01/01/2020', $svc->formatEthiopianDate('2027-09-12'));
        // Gregorian leap day 2024-02-29 -> 21/06/2016
        $this->assertSame('21/06/2016', $svc->formatEthiopianDate('2024-02-29'));
        // Midnight UTC+3 boundary: 2026-10-10 22:00 UTC = 2026-10-11 01:00 Addis = 01/02/2019
        $this->assertSame('01/02/2019', $svc->formatEthiopianDate(Carbon::parse('2026-10-10 22:00:00', 'UTC')));

        // Round-trip Gregorian -> Ethiopian -> Gregorian across 13 months + leap boundary
        $cursor = Carbon::create(2024, 1, 1, 0, 0, 0, EthiopianCalendarService::TIMEZONE);
        for ($i = 0; $i < 1500; $i++) {
            $eth = $svc->gregorianToEthiopian($cursor);
            $back = $svc->ethiopianToGregorian($eth['year'], $eth['month'], $eth['day']);
            $this->assertSame($cursor->format('Y-m-d'), $back->format('Y-m-d'));
            $cursor->addDay();
        }
    }

    public function test_ethiopian_clock_conversion_utc_to_addis_ababa(): void
    {
        $svc = new EthiopianCalendarService();

        $this->assertSame('12:00 morning', $svc->formatEthiopianTime('2026-10-11 03:00:00', 'en'));
        $this->assertSame('5:00 morning', $svc->formatEthiopianTime('2026-10-11 08:00:00', 'en'));
        $this->assertSame('9:00 afternoon', $svc->formatEthiopianTime('2026-10-11 12:00:00', 'en'));
        $this->assertSame('2:00 evening', $svc->formatEthiopianTime('2026-10-11 17:00:00', 'en'));
        $this->assertSame('5:00 ጠዋት', $svc->formatEthiopianTime('2026-10-11 08:00:00', 'am'));
        $this->assertSame('01/02/2019 · 5:00 morning', $svc->formatEthiopianDateTime('2026-10-11 08:00:00', 'en'));
        $this->assertSame('Meskerem 2019', $svc->formatEthiopianMonthYear('2026-09-11', 'en'));
        $this->assertSame('01/01/2019 – 30/01/2019', $svc->formatEthiopianDateRange('2026-09-11', '2026-10-10'));
    }

    public function test_ethiopian_calendar_all_13_months_and_pagume_leap_year(): void
    {
        $this->assertCount(13, EthiopianCalendar::MONTHS_AM);
        $this->assertSame(6, EthiopianCalendar::daysInMonth(2019, 13));
        $this->assertSame(5, EthiopianCalendar::daysInMonth(2018, 13));

        $range = EthiopianCalendar::monthRange(2019, 2); // Tikimt 2019
        $this->assertSame(30, $range['days']);
        $this->assertSame('2026-10-11', $range['from']);
        $this->assertSame('2026-11-09', $range['to']);
    }

    public function test_monthly_matrix_formats_ethiopian_dmy_headers_time_excused_and_missing(): void
    {
        $res = Attendance::monthlyMatrix(['year' => 2019, 'month' => 3]);
        $d1 = EthiopianCalendar::toGregorian(2019, 3, 5)->format('Y-m-d');
        $d2 = EthiopianCalendar::toGregorian(2019, 3, 12)->format('Y-m-d');

        $this->assertCount(2, $res['dates']);
        $this->assertSame('05/03/2019', $res['dates'][0]['eth_date_dmy']);
        $this->assertSame('ኅዳር 5', $res['dates'][0]['label_am']);
        $this->assertSame('Hidar 5', $res['dates'][0]['label_en']);
        $this->assertCount(2, $res['rows']);

        $abebe = $res['rows'][0];
        $sara = $res['rows'][1];

        $this->assertSame('Abebe Kebede', $abebe['full_name']);
        $this->assertSame('5:00', $abebe['cells'][$d1]);
        $this->assertSame('ፈ', $abebe['cells'][$d2]);

        $this->assertSame('Sara Tadesse', $sara['full_name']);
        $this->assertSame('x', $sara['cells'][$d1]);
        $this->assertArrayNotHasKey($d2, $sara['cells']);
    }
}
