<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Courses;
use App\Models\Order;
use App\Models\Subscribers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Simulated revenue, refunds and coupons for the admin.
 */
class FinanceController extends Controller
{
    public function revenue(): View
    {
        $paid = Order::paid();

        $totals = [
            ['label' => 'Sales', 'value' => Order::money((float) (clone $paid)->sum('total')), 'icon' => 'bx-wallet', 'color' => 'green'],
            ['label' => 'Platform share', 'value' => Order::money((float) (clone $paid)->sum('platform_fee')), 'icon' => 'bx-building-house', 'color' => 'blue'],
            ['label' => 'Teachers share', 'value' => Order::money((float) (clone $paid)->sum('teacher_share')), 'icon' => 'bx-user-voice', 'color' => 'purple'],
            ['label' => 'Orders', 'value' => number_format((clone $paid)->count()), 'icon' => 'bx-receipt', 'color' => 'orange'],
        ];

        $months = collect(range(5, 0))->map(fn (int $monthsAgo) => now()->startOfMonth()->subMonths($monthsAgo));
        $chart = $months->map(fn ($start) => [
            'label' => $start->translatedFormat('M'),
            'value' => (float) Order::paid()->whereBetween('paid_at', [$start, $start->copy()->endOfMonth()])->sum('total'),
        ]);

        $topCourses = Order::paid()
            ->select('course_id', DB::raw('count(*) as sales'), DB::raw('sum(total) as revenue'))
            ->groupBy('course_id')
            ->orderByDesc('revenue')
            ->with('course.User')
            ->limit(5)
            ->get();

        $orders = Order::with(['user', 'course'])->latest('paid_at')->paginate(15);

        return view('admin.finance.revenue', compact('totals', 'chart', 'topCourses', 'orders'));
    }

    /**
     * Marks an order refunded and removes the student's access to the course.
     */
    public function refund(Order $order): RedirectResponse
    {
        abort_if($order->isRefunded(), 422);

        DB::transaction(function () use ($order): void {
            $order->update(['status' => Order::STATUS_REFUNDED]);

            if (Subscribers::where('user_id', $order->user_id)->where('courses_id', $order->course_id)->delete()) {
                Courses::whereKey($order->course_id)->where('subscribers', '>', 0)->decrement('subscribers');
            }
        });

        toast(__('Order refunded'), 'success');

        return back();
    }

    public function coupons(): View
    {
        $coupons = Coupon::with('course')->latest()->get();
        $courses = Courses::published()->where('subscribers_status', 'paid')->orderBy('title')->get(['id', 'title', 'translations']);

        return view('admin.finance.coupons', compact('coupons', 'courses'));
    }

    public function storeCoupon(Request $request): RedirectResponse
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $validated = $request->validate([
            'code' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Z0-9_-]+$/', 'unique:coupons,code'],
            'percent_off' => ['required', 'integer', 'min:1', 'max:100'],
            'course_id' => ['nullable', 'integer', 'exists:courses,id'],
            'max_uses' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'expires_at' => ['nullable', 'date', 'after:today'],
        ]);

        Coupon::create($validated);
        toast(__('Coupon created'), 'success');

        return back();
    }

    public function toggleCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->update(['is_active' => ! $coupon->is_active]);
        toast($coupon->is_active ? __('Coupon turned on') : __('Coupon turned off'), 'success');

        return back();
    }

    public function destroyCoupon(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();
        toast(__('Coupon deleted'), 'success');

        return back();
    }
}
