<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Auth\DemoLoginController;
use App\Http\Controllers\Controller;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use App\Services\LearningProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class Settings extends Controller
{
    public function MyAccount(): View
    {
        return view('account._my_account', ['identityLocked' => $this->identityLocked(Auth::user())]);
    }

    /**
     * The courses the user joined, with how far they got in each.
     */
    public function MyCourses(LearningProgress $progress): View
    {
        $joined = Courses::with(['tags', 'User'])
            ->whereIn('id', Subscribers::where('user_id', Auth::id())->pluck('courses_id'))
            ->get();

        $progressByCourse = $progress->progressFor(Auth::user(), $joined);

        $courses = $joined->map(fn (Courses $course): array => [
            'course' => $course,
            'progress' => $progressByCourse[$course->id]['percent'] ?? 0,
        ]);

        $assisting = Auth::user()->assistedCourses()->with('User')->get();

        return view('account.my-courses', compact('courses', 'assisting'));
    }

    public function UpdateAccount(Request $request): RedirectResponse
    {
        $user = $request->user();
        $identityLocked = $this->identityLocked($user);

        if ($request->filled('phone')) {
            $request->merge(['phone' => preg_replace('/[\s\-().]/', '', (string) $request->input('phone'))]);
        }

        $validator = Validator::make($request->all(), [
            'first_name' => ['required', 'string', 'min:2', 'max:30'],
            'last_name' => ['required', 'string', 'min:2', 'max:30'],
            'username' => $identityLocked ? ['nullable'] : ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users', 'username')->ignore($user->id)],
            'email' => $identityLocked ? ['nullable'] : ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'regex:/^\+?[0-9]{9,15}$/'],
            'about' => ['nullable', 'string', 'max:500'],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,jpg', 'max:2048'],
        ], [
            'username.unique' => __('The username has already been taken.'),
            'email.unique' => __('The email has already been taken.'),
            'username.regex' => __('Use English letters, numbers, dots, dashes or underscores in the username.'),
            'phone.regex' => __('Enter a phone number of 9 to 15 digits, optionally starting with +.'),
        ]);

        if ($validator->fails()) {
            toast($validator->errors()->first(), 'error');

            return back()->withErrors($validator)->withInput($request->except('avatar'));
        }

        $values = [
            'first_name' => $request->input('first_name'),
            'last_name' => $request->input('last_name'),
            'phone' => $request->input('phone') ?: null,
            'about' => $request->input('about'),
            'public_profile' => $request->boolean('public_profile') ? 'on' : 'off',
        ];

        if (! $identityLocked) {
            $values['username'] = $request->input('username');
            $values['email'] = $request->input('email');
        }

        if ($request->hasFile('avatar')) {
            $values['avatar'] = basename($request->file('avatar')->store('', 'avatars'));
        }

        $user->update($values);

        toast(__('Data updated successfully'), 'success');

        return back();
    }

    /**
     * In the public demo the shared accounts keep their email and username, so one-click sign-in keeps working for everyone.
     */
    private function identityLocked(User $user): bool
    {
        return config('app.demo_accounts') && in_array($user->email, DemoLoginController::ACCOUNTS, true);
    }
}
