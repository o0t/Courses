<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\User;
use Faker\Factory;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * A sample activity log for the demo site. The entries are generated, not recorded:
 * they use the demo users and courses so the page looks real without showing anyone's IP or browser.
 */
class ActivityLogController extends Controller
{
    /**
     * Event types: label, icon, color and severity.
     *
     * @var array<string, array{label: string, icon: string, color: string, level: string}>
     */
    public const TYPES = [
        'login' => ['label' => 'Signed in', 'icon' => 'bx-log-in', 'color' => 'green', 'level' => 'info'],
        'logout' => ['label' => 'Signed out', 'icon' => 'bx-log-out', 'color' => 'secondary', 'level' => 'info'],
        'failed_login' => ['label' => 'Failed sign-in', 'icon' => 'bx-error', 'color' => 'red', 'level' => 'warning'],
        'course_created' => ['label' => 'Created a course', 'icon' => 'bx-book-add', 'color' => 'blue', 'level' => 'info'],
        'course_published' => ['label' => 'Approved a course', 'icon' => 'bx-check-shield', 'color' => 'teal', 'level' => 'info'],
        'lesson_completed' => ['label' => 'Completed a lesson', 'icon' => 'bx-check-circle', 'color' => 'lime', 'level' => 'info'],
        'enrolled' => ['label' => 'Joined a course', 'icon' => 'bx-user-plus', 'color' => 'azure', 'level' => 'info'],
        'purchase' => ['label' => 'Bought a course', 'icon' => 'bx-cart', 'color' => 'orange', 'level' => 'info'],
        'refund' => ['label' => 'Refunded an order', 'icon' => 'bx-undo', 'color' => 'pink', 'level' => 'warning'],
        'role_changed' => ['label' => 'Changed a role', 'icon' => 'bx-shield-quarter', 'color' => 'purple', 'level' => 'warning'],
        'settings' => ['label' => 'Changed settings', 'icon' => 'bx-cog', 'color' => 'indigo', 'level' => 'warning'],
        'ticket' => ['label' => 'Opened a support ticket', 'icon' => 'bx-support', 'color' => 'yellow', 'level' => 'info'],
        'deleted' => ['label' => 'Deleted content', 'icon' => 'bx-trash', 'color' => 'red', 'level' => 'danger'],
    ];

    private const ENTRY_COUNT = 240;

    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'type' => ['nullable', 'string', 'in:'.implode(',', array_keys(self::TYPES))],
            'level' => ['nullable', 'in:info,warning,danger'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $all = $this->entries();

        $entries = $all
            ->when($filters['type'] ?? null, fn (Collection $items, string $type) => $items->where('type', $type))
            ->when($filters['level'] ?? null, fn (Collection $items, string $level) => $items->where('level', $level))
            ->when($filters['q'] ?? null, fn (Collection $items, string $q) => $items->filter(
                fn (object $entry) => str_contains(mb_strtolower($entry->user.' '.$entry->subject), mb_strtolower($q))
            ))
            ->values();

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = new LengthAwarePaginator($entries->forPage($page, 25)->values(), $entries->count(), 25, $page, [
            'path' => $request->url(),
            'query' => $request->query(),
        ]);

        $stats = [
            ['Events today', $all->where('at', '>=', now()->startOfDay())->count(), 'bx-pulse', 'blue'],
            ['Sign-ins this week', $all->where('type', 'login')->where('at', '>=', now()->subWeek())->count(), 'bx-log-in', 'green'],
            ['Warnings', $all->where('level', 'warning')->count(), 'bx-error', 'yellow'],
            ['Critical', $all->where('level', 'danger')->count(), 'bx-error-circle', 'red'],
        ];

        return view('admin.activity-log', ['entries' => $paginator, 'stats' => $stats, 'filters' => $filters, 'types' => self::TYPES]);
    }

    /**
     * The same sample entries on every visit, generated from the demo users and courses.
     *
     * @return Collection<int, object>
     */
    private function entries(): Collection
    {
        $users = User::with('roles')->limit(30)->get();
        $courses = Courses::limit(20)->get()->map(fn (Courses $course) => $course->title)->values();

        if ($users->isEmpty()) {
            return collect();
        }

        $faker = Factory::create();
        $faker->seed(2026);

        $start = now()->startOfHour();
        $weights = ['login' => 22, 'lesson_completed' => 22, 'logout' => 10, 'enrolled' => 10, 'purchase' => 7, 'failed_login' => 6, 'ticket' => 4,
            'course_created' => 3, 'course_published' => 3, 'refund' => 2, 'role_changed' => 3, 'settings' => 2, 'deleted' => 2];
        $pool = collect($weights)->flatMap(fn (int $weight, string $type) => array_fill(0, $weight, $type))->all();

        return collect(range(1, self::ENTRY_COUNT))->map(function (int $index) use ($faker, $users, $courses, $start, $pool): object {
            $type = $faker->randomElement($pool);
            $user = $users[$faker->numberBetween(0, $users->count() - 1)];
            $course = $courses->isEmpty() ? '' : $courses[$faker->numberBetween(0, $courses->count() - 1)];

            $subject = match ($type) {
                'login', 'logout' => '',
                'failed_login' => __('Wrong password'),
                'role_changed' => __('Student → Teaching assistant'),
                'settings' => __('Site notice'),
                'ticket' => __('Video does not play on my phone'),
                'deleted' => __('A comment in :course', ['course' => $course]),
                'purchase', 'refund' => __(':course · :amount SAR', ['course' => $course, 'amount' => $faker->randomElement([149, 199, 249, 299])]),
                default => $course,
            };

            return (object) [
                'id' => self::ENTRY_COUNT - $index + 1,
                'type' => $type,
                'level' => self::TYPES[$type]['level'],
                'user' => trim($user->first_name.' '.$user->last_name),
                'userModel' => $user,
                'role' => $user->roles->first()?->name ?? 'member',
                'subject' => $subject,
                'device' => $faker->randomElement(['Chrome · Windows', 'Safari · iOS', 'Chrome · Android', 'Firefox · Linux', 'Edge · Windows', 'Safari · macOS']),
                'at' => Carbon::instance($start)->subMinutes($index * 37 + $faker->numberBetween(0, 30)),
            ];
        });
    }
}
