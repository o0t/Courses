<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Models\Courses;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Simulated checkout for paid courses. No payment gateway and no card details: confirming creates a paid order.
 */
class CheckoutController extends Controller
{
    public function show(Request $request, string $title): View|RedirectResponse
    {
        $course = $this->purchasableCourse($title);

        if ($course->hasSubscriber(Auth::user())) {
            return redirect()->route('course.content', $title);
        }

        [$coupon, $couponProblem] = $this->couponFor($request->query('coupon'), $course);

        return view('checkout.show', [
            'course' => $course,
            'coupon' => $coupon,
            'couponCode' => $request->query('coupon'),
            'couponProblem' => $couponProblem,
            'quote' => Order::quote($course, $coupon),
            'methods' => Order::PAYMENT_METHODS,
        ]);
    }

    public function store(Request $request, string $title): RedirectResponse
    {
        $course = $this->purchasableCourse($title);
        $user = Auth::user();

        $validated = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
            'coupon' => ['nullable', 'string', 'max:40'],
        ]);

        if ($course->hasSubscriber($user)) {
            return redirect()->route('course.content', $title);
        }

        [$coupon, $couponProblem] = $this->couponFor($validated['coupon'] ?? null, $course);

        if ($couponProblem) {
            return back()->withErrors(['coupon' => $couponProblem]);
        }

        $order = DB::transaction(function () use ($course, $user, $coupon, $validated): Order {
            $order = Order::create(Order::quote($course, $coupon) + [
                'number' => Order::newNumber(),
                'user_id' => $user->id,
                'course_id' => $course->id,
                'coupon_id' => $coupon?->id,
                'payment_method' => $validated['payment_method'],
                'status' => Order::STATUS_PAID,
                'paid_at' => now(),
            ]);

            $coupon?->increment('used_count');
            $course->enroll($user);

            return $order;
        });

        toast(__('Payment completed. Welcome to the course!'), 'success');

        return redirect()->route('account.invoices.show', $order);
    }

    private function purchasableCourse(string $title): Courses
    {
        $course = Courses::titled($title)->firstOrFail();
        abort_unless($course->isPublished() && $course->isPaid(), 404);

        return $course;
    }

    /**
     * @return array{0: ?Coupon, 1: ?string}
     */
    private function couponFor(?string $code, Courses $course): array
    {
        if (blank($code)) {
            return [null, null];
        }

        $coupon = Coupon::findByCode($code);

        if (! $coupon) {
            return [null, __('This coupon code does not exist.')];
        }

        $problem = $coupon->problemFor($course);

        return $problem ? [null, $problem] : [$coupon, null];
    }
}
