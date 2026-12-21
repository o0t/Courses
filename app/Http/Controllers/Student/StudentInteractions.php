<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Archive;
use App\Models\Comments;
use App\Models\Content;
use App\Models\Likes;
use App\Models\Likes_comments;
use App\Models\Note;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Likes, bookmarks and notes on lessons. Only people who can open the lesson may use them.
 */
class StudentInteractions extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function LikeContent(string $token): JsonResponse
    {
        return response()->json(['active' => $this->toggle(Likes::class, ['content_id' => $this->lesson($token)->id])]);
    }

    public function ArchiveContent(string $token): JsonResponse
    {
        return response()->json(['active' => $this->toggle(Archive::class, ['content_id' => $this->lesson($token)->id])]);
    }

    public function NoteContent(Request $request, string $token): JsonResponse
    {
        $lesson = $this->lesson($token);
        $validated = $request->validate(['note' => ['required', 'string', 'max:5000']]);

        $note = Note::firstOrNew(['user_id' => Auth::id(), 'content_id' => $lesson->id]);
        $note->token ??= Str::random(40);
        $note->note = $validated['note'];
        $note->save();

        return response()->json(['message' => __('Notes saved'), 'note' => $note]);
    }

    public function LikeComment(string $content_token, int $id): RedirectResponse
    {
        $lesson = $this->lesson($content_token);
        $comment = Comments::where('content_id', $lesson->id)->findOrFail($id);

        $liked = $this->toggle(Likes_comments::class, ['content_id' => $lesson->id, 'comment_id' => $comment->id]);

        toast($liked ? __('Comment liked') : __('Like removed'), 'success');

        return back();
    }

    private function lesson(string $token): Content
    {
        $lesson = Content::with('course')->where('token', $token)->firstOrFail();

        abort_unless($lesson->course?->canBeLearnedBy(Auth::user()), 403);

        return $lesson;
    }

    /**
     * Adds the signed-in user's mark, or removes it when it is already there. Returns whether it is now on.
     *
     * @param  class-string<Likes|Archive|Likes_comments>  $model
     * @param  array<string, int>  $target
     */
    private function toggle(string $model, array $target): bool
    {
        $mark = $model::firstOrCreate(['user_id' => Auth::id()] + $target);

        if (! $mark->wasRecentlyCreated) {
            $mark->delete();
        }

        return $mark->wasRecentlyCreated;
    }
}
