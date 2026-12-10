<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use App\Models\user_activities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class Settings extends Controller
{
    public function MyAccount(): View
    {
        return view('account._my_account');
    }

    /**
     * The courses the user joined, with how far they got in each.
     */
    public function MyCourses(): View
    {
        $courses = Courses::with(['tags', 'User'])
            ->whereIn('id', Subscribers::where('user_id', Auth::id())->pluck('courses_id'))
            ->get()
            ->map(function (Courses $course): array {
                $lessons = Content::where('courses_id', $course->id)->lessons()->orderBy('serial')->pluck('serial');
                $lastSerial = user_activities::where('user_id', Auth::id())->where('courses_id', $course->id)->latest('id')->value('serial');
                $done = $lastSerial ? $lessons->filter(fn ($serial) => $serial <= $lastSerial)->count() : 0;

                return [
                    'course' => $course,
                    'progress' => $lessons->isEmpty() ? 0 : (int) round($done / $lessons->count() * 100),
                ];
            });

        $assisting = Auth::user()->assistedCourses()->with('User')->get();

        return view('account.my-courses', compact('courses', 'assisting'));
    }

    public function UpdateAccount(Request $request)
    {

        $valiUsername = $request->has('username') && $request->input('username') !== $request->user()->username
            ? Validator::make($request->all(), [
                'username' => 'required|string|unique:users',
            ], [
                'username.unique' => __('The username has already been taken.'),
            ])
            : null;

        $valiemail = $request->has('email') && $request->input('email') !== $request->user()->email
            ? Validator::make($request->all(), [
                'email' => 'required|string|unique:users',
            ], [
                'email.unique' => __('The email has already been taken.'),
            ])
            : null;

        $validator = Validator::make($request->all(), []);

        if ($validator->fails() || ($valiUsername && $valiUsername->fails()) || ($valiemail && $valiemail->fails())) {
            $firstError = $valiUsername?->errors()->first('username')
                ?? $valiemail?->errors()->first('email')
                ?? $validator->errors()->first();
            toast($firstError, 'error');

            return back()->withErrors($validator)->withInput();
        } else {
            $UserName = $request->input('username');
            $Email = $request->input('email');
        }

        $validatorData = Validator::make($request->all(), [
            'first_name' => 'required|string|min:3|max:20',
            'last_name' => 'required|string|min:3|max:20',
            'phone' => 'required|min:10|max:11',
            'about' => 'nullable|string|min:3|max:500',
        ]);

        if ($validatorData->fails()) {
            toast(__('Data entry error'), 'error');

            return back()->withErrors($validatorData)->withInput();
        }

        if ($request->hasFile('avatar')) {

            $image = $request->file('avatar');
            $imageName = time().'.'.$image->getClientOriginalExtension();
            $image->storeAs('public/user_avatar', $imageName);

            $validatorData = Validator::make($request->all(), [
                'avatar' => 'image|max:2048|mimes:jpeg,png,jpg',
            ]);

        } else {
            $imageName = Auth::user()->avatar;
        }

        $public_profile = $request->public_profile == 'on' ? 'on' : 'off';

        User::find(Auth::user()->id)->update([
            'first_name' => $request->first_name,
            'last_name' => $request->last_name,
            'phone' => $request->phone,
            'about' => $request->about,
            'username' => $UserName,
            'email' => $Email,
            'avatar' => $imageName,
            'public_profile' => $public_profile,
        ]);

        toast(__('Data updated successfully'), 'success');

        return back();
    }
}
