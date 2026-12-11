<?php

namespace Tests\Unit;

use App\Models\Coupon;
use App\Models\Courses;
use App\Models\Order;
use Tests\TestCase;

class OrderQuoteTest extends TestCase
{
    public function test_the_platform_keeps_its_share_and_the_teacher_gets_the_rest(): void
    {
        $quote = Order::quote(new Courses(['price' => 200]));

        $this->assertSame([
            'price' => 200.0,
            'discount' => 0.0,
            'total' => 200.0,
            'teacher_share' => 140.0,
            'platform_fee' => 60.0,
        ], $quote);
    }

    public function test_a_coupon_lowers_the_total_before_the_split(): void
    {
        $quote = Order::quote(new Courses(['price' => 149]), new Coupon(['percent_off' => 25]));

        $this->assertSame(37.25, $quote['discount']);
        $this->assertSame(111.75, $quote['total']);
        $this->assertSame(33.53, $quote['platform_fee']);
        $this->assertSame(78.22, $quote['teacher_share']);
        $this->assertSame($quote['total'], round($quote['platform_fee'] + $quote['teacher_share'], 2));
    }

    public function test_a_full_discount_makes_the_course_free(): void
    {
        $quote = Order::quote(new Courses(['price' => 99]), new Coupon(['percent_off' => 100]));

        $this->assertSame(0.0, $quote['total']);
        $this->assertSame(0.0, $quote['teacher_share']);
    }

    public function test_money_shows_two_decimals_in_each_language(): void
    {
        app()->setLocale('en');
        $this->assertSame('1,250.50 SAR', Order::money(1250.5));

        app()->setLocale('ar');
        $this->assertStringContainsString('1,250.50', Order::money(1250.5));
        $this->assertStringContainsString('ر.س', Order::money(1250.5));
    }
}
