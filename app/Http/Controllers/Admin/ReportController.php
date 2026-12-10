<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The support desk: every ticket, its conversation and the admin's replies.
 */
class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status', Report::STATUS_OPEN);

        $reports = Report::with('user')
            ->withCount('messages')
            ->when(in_array($status, Report::STATUSES, true), fn ($query) => $query->where('status', $status))
            ->latest('updated_at')
            ->paginate(20)
            ->withQueryString();

        $counts = Report::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.reports', compact('reports', 'status', 'counts'));
    }

    public function show(Report $report): View
    {
        $report->load('messages.user', 'user');

        return view('admin.report-show', compact('report'));
    }

    public function reply(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']]);
        $report->reply(Auth::user(), $validated['body']);

        toast(__('Reply sent'), 'success');

        return redirect()->route('admin.reports.show', $report);
    }

    public function toggle(Report $report): RedirectResponse
    {
        $report->update(['status' => $report->isResolved() ? Report::STATUS_OPEN : Report::STATUS_RESOLVED]);
        toast($report->isResolved() ? __('Ticket closed') : __('Ticket reopened'), 'success');

        return back();
    }

    public function attachment(Report $report): StreamedResponse
    {
        abort_unless($report->attachment && Storage::disk('local')->exists($report->attachment), 404);

        return Storage::disk('local')->response($report->attachment);
    }
}
