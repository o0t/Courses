<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Cron\CronExpression;

/**
 * When the public demo puts its data back to the starting point.
 */
class DemoSchedule
{
    /** Hours between resets; only values that divide a day evenly keep the times the same every day. */
    private const ALLOWED_HOURS = [1, 2, 3, 4, 6, 8, 12, 24];

    public static function hours(): int
    {
        $hours = (int) config('app.demo_reset_hours', 6);

        return in_array($hours, self::ALLOWED_HOURS, true) ? $hours : 6;
    }

    public static function cron(): string
    {
        return self::hours() === 24 ? '0 0 * * *' : '0 */'.self::hours().' * * *';
    }

    public static function nextResetAt(?CarbonImmutable $from = null): CarbonImmutable
    {
        $from ??= CarbonImmutable::now();
        $next = (new CronExpression(self::cron()))->getNextRunDate($from->toDateTime(), 0, false, config('app.timezone'));

        return CarbonImmutable::instance($next);
    }
}
