<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Phase A of the platform structure: teaching assistants, course review and account suspension.
 */
return new class extends Migration
{
    /**
     * New permissions and the roles that get them.
     *
     * @var array<string, list<string>>
     */
    private const PERMISSIONS = [
        'answer-questions' => ['assistant', 'teacher', 'admin'],
        'review-projects' => ['assistant', 'teacher', 'admin'],
        'view-own-earnings' => ['teacher', 'admin'],
        'approve-courses' => ['admin'],
        'manage-finance' => ['admin'],
        'manage-platform' => ['admin'],
    ];

    public function up(): void
    {
        Schema::create('course_assistants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('courses')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['course_id', 'user_id']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('theme');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->timestamp('submitted_at')->nullable()->after('status');
            $table->text('review_note')->nullable()->after('submitted_at');
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (['member', 'student', 'assistant', 'teacher', 'admin'] as $roleName) {
            Role::findOrCreate($roleName, 'web');
        }

        foreach (self::PERMISSIONS as $permissionName => $roleNames) {
            $permission = Permission::findOrCreate($permissionName, 'web');

            foreach ($roleNames as $roleName) {
                Role::findByName($roleName, 'web')->givePermissionTo($permission);
            }
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', array_keys(self::PERMISSIONS))->delete();
        Role::where('name', 'assistant')->delete();

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn(['submitted_at', 'review_note']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('suspended_at');
        });

        Schema::dropIfExists('course_assistants');
    }
};
