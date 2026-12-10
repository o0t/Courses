<?php

namespace App\Http\Controllers\Teacher\Content;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Quizzes and coding exercises: lessons whose content is stored as JSON.
 */
class InteractiveLessonController extends Controller
{
    public function create(string $url, string $type): View
    {
        $Course = $this->ownedCourse($url);
        $Content = new Content(['type' => $type, 'courses_id' => $Course->id]);

        return view('teacher.course.content.interactive', compact('Course', 'Content'));
    }

    public function store(Request $request, string $url, string $type): RedirectResponse
    {
        $course = $this->ownedCourse($url);

        Content::create([
            'courses_id' => $course->id,
            'type' => $type,
            'title' => $request->string('title')->trim()->toString(),
            'content' => $this->validatedPayload($request, $type),
        ]);

        $course->increment('count_lessons');
        $type === 'quiz' ? $course->increment('count_tests') : null;

        toast($type === 'quiz' ? __('Quiz created') : __('Exercise created'), 'success');

        return redirect()->route('teacher.course.contents.home', $course->url);
    }

    public function edit(Content $content): View
    {
        $this->authorizeOwner($content);

        $Content = $content;
        $Course = $content->course;

        return view('teacher.course.content.interactive', compact('Course', 'Content'));
    }

    public function update(Request $request, Content $content): RedirectResponse
    {
        $this->authorizeOwner($content);

        $content->update([
            'title' => $request->string('title')->trim()->toString(),
            'content' => $this->validatedPayload($request, $content->type),
        ]);

        toast(__('Data updated successfully'), 'success');

        return redirect()->route('teacher.course.contents.home', $content->course->url);
    }

    /**
     * Validate the builder form and encode it as the lesson's JSON content.
     */
    private function validatedPayload(Request $request, string $type): string
    {
        if ($type === 'quiz') {
            $validated = $request->validate([
                'title' => ['required', 'string', 'min:3', 'max:255'],
                'questions' => ['required', 'array', 'min:1', 'max:30'],
                'questions.*.question' => ['required', 'string', 'max:500'],
                'questions.*.options' => ['required', 'array', 'min:2', 'max:6'],
                'questions.*.options.*' => ['required', 'string', 'max:255'],
                'questions.*.answer' => ['required', 'integer', 'min:0'],
            ]);

            $questions = collect($validated['questions'])->values()->map(function (array $question, int $index): array {
                $options = array_values($question['options']);

                if ((int) $question['answer'] >= count($options)) {
                    throw ValidationException::withMessages([
                        "questions.$index.answer" => __('Choose the correct answer for question :number.', ['number' => $index + 1]),
                    ]);
                }

                return ['question' => $question['question'], 'options' => $options, 'answer' => (int) $question['answer']];
            });

            return json_encode(['questions' => $questions->all()], JSON_UNESCAPED_UNICODE);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'min:3', 'max:255'],
            'instructions' => ['required', 'string', 'max:5000'],
            'starter' => ['nullable', 'string', 'max:10000'],
            'tests' => ['required', 'array', 'min:1', 'max:20'],
            'tests.*.name' => ['required', 'string', 'max:255'],
            'tests.*.code' => ['required', 'string', 'max:1000'],
        ]);

        return json_encode([
            'language' => 'javascript',
            'instructions' => $validated['instructions'],
            'starter' => (string) ($validated['starter'] ?? ''),
            'tests' => array_values(array_map(fn (array $test) => ['name' => $test['name'], 'code' => $test['code']], $validated['tests'])),
        ], JSON_UNESCAPED_UNICODE);
    }

    private function ownedCourse(string $url): Courses
    {
        return Courses::where('url', $url)->where('user_id', Auth::id())->firstOrFail();
    }

    private function authorizeOwner(Content $content): void
    {
        abort_unless($content->course?->user_id === Auth::id() && ($content->isQuiz() || $content->isExercise()), 403);
    }
}
