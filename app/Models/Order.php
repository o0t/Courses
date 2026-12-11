<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * A simulated course purchase. Demo only: no money moves and no card details are collected.
 */
class Order extends Model
{
    /** Share of each sale the platform keeps; the rest goes to the teacher. */
    public const PLATFORM_FEE_PERCENT = 30;

    /** @var array<string, array{label: string, icon: string}> */
    public const PAYMENT_METHODS = [
        'card' => ['label' => 'Credit card', 'icon' => 'bx-credit-card'],
        'mada' => ['label' => 'Mada', 'icon' => 'bx-credit-card-front'],
        'apple_pay' => ['label' => 'Apple Pay', 'icon' => 'bxl-apple'],
        'stc_pay' => ['label' => 'STC Pay', 'icon' => 'bx-mobile-alt'],
    ];

    public const STATUS_PAID = 'paid';

    public const STATUS_REFUNDED = 'refunded';

    protected $fillable = ['number', 'user_id', 'course_id', 'coupon_id', 'price', 'discount', 'total', 'teacher_share', 'platform_fee', 'payment_method', 'status', 'paid_at'];

    protected function casts(): array
    {
        return [
            'price' => 'float',
            'discount' => 'float',
            'total' => 'float',
            'teacher_share' => 'float',
            'platform_fee' => 'float',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Courses::class, 'course_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('status', self::STATUS_PAID);
    }

    public function isRefunded(): bool
    {
        return $this->status === self::STATUS_REFUNDED;
    }

    public function paymentMethodLabel(): string
    {
        return __(self::PAYMENT_METHODS[$this->payment_method]['label'] ?? $this->payment_method);
    }

    /**
     * Prices a purchase, splitting the total between the teacher and the platform.
     *
     * @return array{price: float, discount: float, total: float, teacher_share: float, platform_fee: float}
     */
    public static function quote(Courses $course, ?Coupon $coupon = null): array
    {
        $price = (float) $course->price;
        $discount = $coupon ? $coupon->discountOn($price) : 0.0;
        $total = max(0.0, round($price - $discount, 2));
        $platformFee = round($total * self::PLATFORM_FEE_PERCENT / 100, 2);

        return [
            'price' => $price,
            'discount' => $discount,
            'total' => $total,
            'teacher_share' => round($total - $platformFee, 2),
            'platform_fee' => $platformFee,
        ];
    }

    public static function money(float $amount): string
    {
        return __(':amount SAR', ['amount' => number_format($amount, 2)]);
    }

    public static function newNumber(): string
    {
        do {
            $number = 'RQ-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (static::where('number', $number)->exists());

        return $number;
    }
}
