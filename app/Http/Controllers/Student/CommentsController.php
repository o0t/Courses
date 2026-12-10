<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Subscribers;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class CommentsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Add a comment to a lesson. Only the course owner and its subscribers may comment.
     */
    public function CreateComment(Request $request, string $token): RedirectResponse
    {
        $content = Content::with('course')->where('token', $token)->firstOrFail();
        $course = $content->course;

        abort_unless($course && $course->canBeLearnedBy(Auth::user()), 403);
        abort_if($content->allow_comments !== 'yes', 403);

        $validated = $request->validate(['comment' => ['required', 'string', 'max:5000']]);

        Comments::create([
            'user_id' => Auth::id(),
            'content_id' => $content->id,
            'comment' => $validated['comment'],
            'token' => Str::uuid()->toString(),
        ]);

        $content->increment('comments');

        toast(__('Comment added'), 'success');

        return redirect()->to(route('course.content.get', ['title' => $course->title, 'token' => $content->token]).'#comments');
    }

    /**
     * Reply under a lesson question. Anyone who can open the lessons may join the discussion.
     */
    public function reply(Request $request, string $token): RedirectResponse
    {
        $question = Comments::with('content.course')->where('token', $token)->whereNull('parent_id')->firstOrFail();
        $content = $question->content;
        $course = $content?->course;

        abort_unless($course && $course->canBeLearnedBy(Auth::user()), 403);
        abort_if($content->allow_comments !== 'yes', 403);

        $validated = $request->validate(['comment' => ['required', 'string', 'max:5000']]);

        Comments::create([
            'user_id' => Auth::id(),
            'content_id' => $content->id,
            'parent_id' => $question->id,
            'comment' => $validated['comment'],
            'token' => Str::uuid()->toString(),
        ]);

        toast(__('Reply added'), 'success');

        if ($request->input('back') === 'reviews' && $course->isStaff(Auth::user())) {
            return redirect()->route('teacher.reviews', ['tab' => 'questions']);
        }

        return redirect()->to(route('course.content.get', ['title' => $course->title, 'token' => $content->token]).'#comment-'.$question->id);
    }
}
