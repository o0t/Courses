<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * The teacher's simulated earnings: their share of every sale of their courses.
 */
class EarningsController extends Controller
{
    public function __invoke(): View
    {
        $sales = Order::paid()->whereHas('course', fn ($query) => $query->where('user_id', Auth::id()));

        $summary = [
            'earned' => (float) (clone $sales)->sum('teacher_share'),
            'thisMonth' => (float) (clone $sales)->where('paid_at', '>=', now()->startOfMonth())->sum('teacher_share'),
            'sales' => (clone $sales)->count(),
            'refunds' => Order::where('status', Order::STATUS_REFUNDED)->whereHas('course', fn ($query) => $query->where('user_id', Auth::id()))->count(),
        ];

        $byCourse = (clone $sales)
            ->select('course_id', DB::raw('count(*) as sales'), DB::raw('sum(teacher_share) as earned'))
            ->groupBy('course_id')
            ->orderByDesc('earned')
            ->with('course')
            ->get();

        $recent = (clone $sales)->with(['user', 'course'])->latest('paid_at')->limit(10)->get();

        return view('teacher.earnings.index', compact('summary', 'byCourse', 'recent'));
    }
}
