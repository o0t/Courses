<?php

namespace App\Http\Controllers\Report;

use App\Http\Controllers\Controller;
use App\Models\Report;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Lets a signed-in user report a problem and see their earlier reports.
 */
class UserController extends Controller
{
    public function index(): View
    {
        $reports = Report::where('user_id', Auth::id())->latest()->get();

        return view('report.create-repoort', compact('reports'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'attachment' => ['nullable', 'image', 'max:5120'],
        ]);

        Report::create([
            'user_id' => Auth::id(),
            'title' => $validated['title'],
            'description' => $validated['description'],
            'attachment' => $request->file('attachment')?->store('reports', 'local'),
        ]);

        toast(__('Thank you, your report was sent.'), 'success');

        return redirect()->route('report');
    }
}
