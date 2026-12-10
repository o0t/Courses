<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\LearningPath;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Learning paths: create, edit, publish and order the courses inside each one.
 */
class PathController extends Controller
{
    /** @var list<string> */
    private const COLORS = ['blue', 'azure', 'indigo', 'purple', 'pink', 'red', 'orange', 'yellow', 'lime', 'green', 'teal', 'cyan'];

    public function index(): View
    {
        $paths = LearningPath::withCount('courses')->orderBy('sort')->get();

        return view('admin.paths.index', compact('paths'));
    }

    public function create(): View
    {
        return $this->form(new LearningPath(['color' => 'blue', 'icon' => 'bx-map-alt', 'level' => 'beginner']));
    }

    public function store(Request $request): RedirectResponse
    {
        $path = new LearningPath;
        $this->save($request, $path);
        toast(__('Path created'), 'success');

        return redirect()->route('admin.paths.edit', $path);
    }

    public function edit(LearningPath $path): View
    {
        return $this->form($path->load('courses'));
    }

    public function update(Request $request, LearningPath $path): RedirectResponse
    {
        $this->save($request, $path);
        toast(__('Path updated'), 'success');

        return redirect()->route('admin.paths.edit', $path);
    }

    public function destroy(LearningPath $path): RedirectResponse
    {
        $path->courses()->detach();
        $path->delete();
        toast(__('Path deleted'), 'success');

        return redirect()->route('admin.paths.index');
    }

    private function form(LearningPath $path): View
    {
        $courses = Courses::published()->orderBy('title')->get(['id', 'title', 'translations']);
        $positions = $path->exists ? $path->courses->pluck('pivot.position', 'id') : collect();

        return view('admin.paths.form', ['path' => $path, 'courses' => $courses, 'positions' => $positions, 'colors' => self::COLORS]);
    }

    private function save(Request $request, LearningPath $path): void
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'summary' => ['required', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:5000'],
            'icon' => ['required', 'string', 'regex:/^bx[sl]?-[a-z0-9-]+$/', 'max:60'],
            'color' => ['required', Rule::in(self::COLORS)],
            'level' => ['required', Rule::in(['beginner', 'intermediate', 'professional', 'all'])],
            'sort' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'is_published' => ['boolean'],
            'courses' => ['array'],
            'courses.*' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        foreach (['title', 'summary', 'description'] as $field) {
            $path->{$field} = $validated[$field] ?? '';
        }

        $path->fill([
            'icon' => $validated['icon'],
            'color' => $validated['color'],
            'level' => $validated['level'],
            'sort' => $validated['sort'] ?? 0,
            'is_published' => $request->boolean('is_published'),
        ]);

        if (! $path->exists) {
            $path->slug = $this->uniqueSlug($validated['title']);
        }

        $path->save();

        $chosen = collect($validated['courses'] ?? [])->filter()->sort();
        $validIds = Courses::published()->whereIn('id', $chosen->keys())->pluck('id');
        $path->courses()->sync($chosen->only($validIds->all())->map(fn (int $position) => ['position' => $position])->all());
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'path';
        $slug = $base;

        for ($i = 2; LearningPath::where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
