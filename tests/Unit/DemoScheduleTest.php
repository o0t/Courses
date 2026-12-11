<?php

namespace Tests\Unit;

use App\Support\DemoSchedule;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class DemoScheduleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['app.timezone' => 'UTC']);
    }

    public function test_the_cron_matches_the_chosen_hours(): void
    {
        config(['app.demo_reset_hours' => 6]);
        $this->assertSame('0 */6 * * *', DemoSchedule::cron());

        config(['app.demo_reset_hours' => 1]);
        $this->assertSame('0 */1 * * *', DemoSchedule::cron());

        config(['app.demo_reset_hours' => 24]);
        $this->assertSame('0 0 * * *', DemoSchedule::cron());
    }

    public function test_hours_that_do_not_divide_a_day_fall_back_to_six(): void
    {
        foreach ([0, 5, 7, 25, -3] as $hours) {
            config(['app.demo_reset_hours' => $hours]);
            $this->assertSame(6, DemoSchedule::hours(), "{$hours} hours should fall back to 6.");
        }
    }

    public function test_the_next_reset_is_the_next_fixed_hour(): void
    {
        config(['app.demo_reset_hours' => 8]);

        $this->assertSame('2026-12-11 16:00', DemoSchedule::nextResetAt(CarbonImmutable::parse('2026-12-11 08:00', 'UTC'))->format('Y-m-d H:i'));
        $this->assertSame('2026-12-12 00:00', DemoSchedule::nextResetAt(CarbonImmutable::parse('2026-12-11 23:59', 'UTC'))->format('Y-m-d H:i'));
    }
}
