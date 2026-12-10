<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Support tickets for a signed-in member: open one, follow the conversation, reply or close it.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $reports = Report::where('user_id', Auth::id())->withCount('messages')->latest('updated_at')->get();

        return view('report.create-repoort', compact('reports'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'attachment' => ['nullable', 'image', 'max:5120'],
        ]);

        $report = Report::create([
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'attachment' => $request->file('attachment')?->store('reports', 'local'),
            'status' => Report::STATUS_OPEN,
        ]);

        toast(__('Thank you, your report was sent.'), 'success');

        return redirect()->route('report.show', $report);
    }

    public function show(Report $report): View
    {
        $this->authorizeOwner($report);

        $report->load('messages.user', 'user');

        return view('report.show', compact('report'));
    }

    public function reply(Request $request, Report $report): RedirectResponse
    {
        $this->authorizeOwner($report);

        $validated = $request->validate(['body' => ['required', 'string', 'min:2', 'max:5000']]);
        $report->reply(Auth::user(), $validated['body']);

        toast(__('Reply sent'), 'success');

        return redirect()->route('report.show', $report);
    }

    public function resolve(Report $report): RedirectResponse
    {
        $this->authorizeOwner($report);

        $report->update(['status' => Report::STATUS_RESOLVED]);
        toast(__('Ticket closed'), 'success');

        return redirect()->route('report.show', $report);
    }

    private function authorizeOwner(Report $report): void
    {
        abort_unless($report->user_id === Auth::id(), 403);
    }
}
