<?php

namespace Database\Seeders;

use App\Models\Courses;
use App\Models\Subscribers;
use App\Models\User;
use App\Models\user_activities;
use Illuminate\Database\Seeder;

class SubscribersSeeder extends Seeder
{
    /**
     * Subscribe the users who have no role to one to three random courses and make them students.
     */
    public function run(): void
    {
        $courses = Courses::all();

        if ($courses->isEmpty()) {
            return;
        }

        User::doesntHave('roles')->get()->each(function (User $user) use ($courses): void {
            $user->assignRole('student');

            $courses->random(min(random_int(1, 3), $courses->count()))->each(function (Courses $course) use ($user): void {
                Subscribers::create(['user_id' => $user->id, 'courses_id' => $course->id]);
                user_activities::create(['user_id' => $user->id, 'courses_id' => $course->id]);
                $course->increment('subscribers');
            });
        });
    }
}
