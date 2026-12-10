<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', 'open');

        $reports = Report::with('user')
            ->when(in_array($status, ['open', 'resolved'], true), fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.reports', compact('reports', 'status'));
    }

    public function toggle(Report $report): RedirectResponse
    {
        $report->update(['status' => $report->status === 'open' ? 'resolved' : 'open']);

        return back();
    }

    public function attachment(Report $report): StreamedResponse
    {
        abort_unless($report->attachment && Storage::disk('local')->exists($report->attachment), 404);

        return Storage::disk('local')->response($report->attachment);
    }
}
