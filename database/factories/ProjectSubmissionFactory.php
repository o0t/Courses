<?php

namespace Database\Factories;

use App\Models\Courses;
use App\Models\ProjectSubmission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProjectSubmission>
 */
class ProjectSubmissionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'course_id' => Courses::factory(),
            'title' => fake()->sentence(3),
            'repository_url' => 'https://github.com/example/'.fake()->slug(2),
            'status' => 'pending',
        ];
    }
}
