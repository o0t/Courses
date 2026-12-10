<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Report;
use App\Models\Subscribers;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $stats = [
            'Users' => User::count(),
            'Courses' => Courses::count(),
            'Courses in review' => Courses::where('status', Courses::STATUS_IN_REVIEW)->count(),
            'Lessons' => Content::lessons()->count(),
            'Subscriptions' => Subscribers::count(),
            'Open reports' => Report::where('status', 'open')->count(),
        ];

        $latestUsers = User::latest()->limit(5)->get();
        $latestReports = Report::with('user')->where('status', 'open')->latest()->limit(5)->get();

        return view('admin.dashboard', compact('stats', 'latestUsers', 'latestReports'));
    }
}
