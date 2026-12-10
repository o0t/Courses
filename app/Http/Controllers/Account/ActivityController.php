<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Comments;
use App\Models\Likes;
use App\Models\Likes_comments;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Everything the member did in their lessons: liked lessons and questions, questions asked, replies and saved notes.
 */
class ActivityController extends Controller
{
    /** @var list<string> */
    public const TABS = ['all', 'likes', 'questions', 'replies', 'notes'];

    private const PER_TYPE = 60;

    public function __invoke(Request $request): View
    {
        $userId = Auth::id();
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'all';

        $counts = [
            'likes' => Likes::where('user_id', $userId)->count() + Likes_comments::where('user_id', $userId)->count(),
            'questions' => Comments::where('user_id', $userId)->whereNull('parent_id')->count(),
            'replies' => Comments::where('user_id', $userId)->whereNotNull('parent_id')->count(),
            'notes' => Note::where('user_id', $userId)->count(),
        ];
        $counts['all'] = array_sum($counts);

        $items = collect()
            ->when(in_array($tab, ['all', 'likes'], true), fn (Collection $items) => $items->concat($this->likes($userId)))
            ->when(in_array($tab, ['all', 'questions'], true), fn (Collection $items) => $items->concat($this->comments($userId, questions: true)))
            ->when(in_array($tab, ['all', 'replies'], true), fn (Collection $items) => $items->concat($this->comments($userId, questions: false)))
            ->when(in_array($tab, ['all', 'notes'], true), fn (Collection $items) => $items->concat($this->notes($userId)))
            ->filter(fn (object $item) => $item->lesson && $item->lesson->course)
            ->sortByDesc('at')
            ->values();

        return view('account.activity', compact('items', 'counts', 'tab'));
    }

    /**
     * @return Collection<int, object>
     */
    private function likes(int $userId): Collection
    {
        $lessonLikes = Likes::with('content.course')->where('user_id', $userId)->latest()->limit(self::PER_TYPE)->get()
            ->map(fn (Likes $like) => (object) ['type' => 'like', 'lesson' => $like->content, 'text' => null, 'at' => $like->created_at]);

        $commentLikes = Likes_comments::with(['comment', 'content.course'])->where('user_id', $userId)->latest()->limit(self::PER_TYPE)->get()
            ->map(fn (Likes_comments $like) => (object) ['type' => 'comment-like', 'lesson' => $like->content, 'text' => $like->comment?->comment, 'at' => $like->created_at]);

        return $lessonLikes->concat($commentLikes);
    }

    /**
     * @return Collection<int, object>
     */
    private function comments(int $userId, bool $questions): Collection
    {
        return Comments::with(['content.course', 'parent.User'])
            ->where('user_id', $userId)
            ->when($questions, fn ($query) => $query->whereNull('parent_id'), fn ($query) => $query->whereNotNull('parent_id'))
            ->latest()
            ->limit(self::PER_TYPE)
            ->get()
            ->map(fn (Comments $comment) => (object) [
                'type' => $questions ? 'question' : 'reply',
                'lesson' => $comment->content,
                'text' => $comment->comment,
                'context' => $questions ? null : $comment->parent?->comment,
                'at' => $comment->created_at,
            ]);
    }

    /**
     * @return Collection<int, object>
     */
    private function notes(int $userId): Collection
    {
        return Note::with('content.course')->where('user_id', $userId)->latest()->limit(self::PER_TYPE)->get()
            ->map(fn (Note $note) => (object) ['type' => 'note', 'lesson' => $note->content, 'text' => $note->note, 'at' => $note->created_at]);
    }
}
