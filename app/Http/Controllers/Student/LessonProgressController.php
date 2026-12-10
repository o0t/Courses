<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use App\Models\QuizAttempt;
use App\Services\LearningProgress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Marking lessons as done, grading quizzes and recording solved coding exercises.
 */
class LessonProgressController extends Controller
{
    public function __construct(private LearningProgress $progress)
    {
        $this->middleware('auth');
    }

    /**
     * Marks a video, text or file lesson as done. The lesson page calls this on its own when the
     * video ends or the student reaches the end of the lesson; there is no button.
     */
    public function complete(Request $request, string $title, string $token): JsonResponse|RedirectResponse
    {
        [$course, $lesson] = $this->findLesson($title, $token);

        abort_if($lesson->isQuiz() || $lesson->isExercise(), 422, __('Quizzes and exercises are completed by passing them.'));

        $isNew = ! $lesson->completions()->where('user_id', Auth::id())->exists();

        if ($isNew) {
            $this->progress->complete(Auth::user(), $lesson);
        }

        if ($request->expectsJson()) {
            return response()->json(['completed' => true, 'new' => $isNew, 'progress' => $this->progress->courseProgress(Auth::user(), $course)]);
        }

        return redirect()->route('course.content.get', ['title' => $title, 'token' => $token]);
    }

    /**
     * Grade a quiz on the server. Passing it completes the lesson.
     */
    public function submitQuiz(Request $request, string $title, string $token): RedirectResponse
    {
        [, $lesson] = $this->findLesson($title, $token);
        abort_unless($lesson->isQuiz(), 404);

        $questions = $lesson->quizQuestions();
        $validated = $request->validate([
            'answers' => ['required', 'array', 'size:'.count($questions)],
            'answers.*' => ['required', 'integer', 'min:0'],
        ], ['answers.size' => __('Answer every question before submitting.')]);

        $answers = collect($questions)->keys()->map(fn (int $index) => (int) ($validated['answers'][$index] ?? -1))->all();
        $score = collect($questions)->filter(fn (array $question, int $index) => $answers[$index] === (int) $question['answer'])->count();

        $attempt = QuizAttempt::create([
            'user_id' => Auth::id(),
            'content_id' => $lesson->id,
            'score' => $score,
            'total' => count($questions),
            'answers' => $answers,
        ]);

        if ($attempt->passed()) {
            $this->progress->complete(Auth::user(), $lesson);
            toast(__('You passed with :percent%', ['percent' => $attempt->percentage()]), 'success');
        } else {
            toast(__('You scored :percent%. You need :pass% to pass.', ['percent' => $attempt->percentage(), 'pass' => Content::QUIZ_PASS_PERCENT]), 'warning');
        }

        return redirect()->route('course.content.get', ['title' => $title, 'token' => $token])->withFragment('quiz');
    }

    /**
     * The code lab reports that every test passed. Tests run in the student's browser.
     */
    public function solveExercise(string $title, string $token): JsonResponse
    {
        [, $lesson] = $this->findLesson($title, $token);
        abort_unless($lesson->isExercise(), 404);

        $this->progress->complete(Auth::user(), $lesson);

        return response()->json(['completed' => true, 'message' => __('Exercise solved. Well done!')]);
    }

    /**
     * @return array{0: Courses, 1: Content}
     */
    private function findLesson(string $title, string $token): array
    {
        $course = Courses::titled($title)->firstOrFail();
        abort_unless($course->canBeLearnedBy(Auth::user()), 403);

        $lesson = Content::lessons()->where('courses_id', $course->id)->where('token', $token)->firstOrFail();

        return [$course, $lesson];
    }
}
