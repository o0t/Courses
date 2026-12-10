<?php

namespace Tests\Feature;

use App\Models\Coupon;
use App\Models\Courses;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DemoPaymentsTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;

    private User $student;

    private Courses $course;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['admin', 'teacher', 'student', 'member'] as $role) {
            Role::findOrCreate($role);
        }

        $this->teacher = User::factory()->create()->assignRole('teacher');
        $this->student = User::factory()->create()->assignRole('member');
        $this->course = Courses::factory()->create([
            'user_id' => $this->teacher->id, 'title' => 'Paid course', 'url' => 'paid-course',
            'subscribers_status' => 'paid', 'price' => 200, 'subscribers' => 0,
        ]);
    }

    public function test_joining_a_paid_course_goes_to_the_demo_checkout(): void
    {
        $this->actingAs($this->student)->post(route('course.subscribe', 'Paid course'))
            ->assertRedirect(route('checkout.show', 'Paid course'));

        $this->actingAs($this->student)->get(route('checkout.show', 'Paid course'))
            ->assertOk()->assertSee('200.00')->assertDontSee('card number', false);

        $this->assertFalse($this->course->hasSubscriber($this->student));
    }

    public function test_demo_payment_with_a_coupon_enrolls_and_splits_the_money(): void
    {
        $coupon = Coupon::create(['code' => 'WELCOME20', 'percent_off' => 20]);

        $this->actingAs($this->student)->get(route('checkout.show', ['title' => 'Paid course', 'coupon' => 'welcome20']))
            ->assertOk()->assertSee('160.00');

        $this->actingAs($this->student)->post(route('checkout.store', 'Paid course'), ['payment_method' => 'mada', 'coupon' => 'WELCOME20'])
            ->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertSame(160.0, $order->total);
        $this->assertSame(40.0, $order->discount);
        $this->assertSame(48.0, $order->platform_fee);
        $this->assertSame(112.0, $order->teacher_share);
        $this->assertSame(1, $coupon->fresh()->used_count);
        $this->assertTrue($this->course->fresh()->hasSubscriber($this->student));

        $this->actingAs($this->student)->get(route('account.invoices.show', $order))->assertOk()->assertSee($order->number);
        $this->actingAs(User::factory()->create())->get(route('account.invoices.show', $order))->assertForbidden();

        $this->actingAs($this->teacher)->get(route('teacher.earnings'))->assertOk()->assertSee('112.00');
    }

    public function test_invalid_coupons_are_refused(): void
    {
        Coupon::create(['code' => 'OLD', 'percent_off' => 50, 'expires_at' => now()->subDay()]);
        Coupon::create(['code' => 'OTHER', 'percent_off' => 50, 'course_id' => Courses::factory()->create(['user_id' => $this->teacher->id])->id]);

        foreach (['OLD', 'OTHER', 'NOPE'] as $code) {
            $this->actingAs($this->student)->post(route('checkout.store', 'Paid course'), ['payment_method' => 'card', 'coupon' => $code])
                ->assertSessionHasErrors('coupon');
        }

        $this->assertSame(0, Order::count());
    }

    public function test_admin_refund_removes_access(): void
    {
        $admin = User::factory()->create()->assignRole('admin');
        $this->actingAs($this->student)->post(route('checkout.store', 'Paid course'), ['payment_method' => 'card']);
        $order = Order::firstOrFail();

        $this->actingAs($admin)->get(route('admin.finance.revenue'))->assertOk()->assertSee($order->number);
        $this->actingAs($admin)->put(route('admin.finance.refund', $order))->assertRedirect();

        $this->assertTrue($order->fresh()->isRefunded());
        $this->assertFalse($this->course->fresh()->hasSubscriber($this->student));
    }

    public function test_admin_creates_coupons_and_teacher_sets_the_price(): void
    {
        $admin = User::factory()->create()->assignRole('admin');

        $this->actingAs($admin)->post(route('admin.coupons.store'), ['code' => 'spring10', 'percent_off' => 10])->assertRedirect();
        $this->assertDatabaseHas('coupons', ['code' => 'SPRING10']);
        $this->actingAs($this->student)->get(route('admin.coupons.index'))->assertForbidden();

        $this->actingAs($this->teacher)->put(route('teacher.course.pricing', 'paid-course'), ['subscribers_status' => 'paid', 'price' => 0])
            ->assertSessionHasErrors('price');
        $this->actingAs($this->teacher)->put(route('teacher.course.pricing', 'paid-course'), ['subscribers_status' => 'free'])->assertRedirect();
        $this->assertFalse($this->course->fresh()->isPaid());
    }
}
