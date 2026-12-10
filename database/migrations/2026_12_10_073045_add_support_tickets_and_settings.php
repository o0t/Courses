<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reports become support tickets: a conversation with a status.
        Schema::table('reports', function (Blueprint $table): void {
            $table->string('status', 20)->default('open')->change();
            $table->timestamp('last_reply_at')->nullable()->after('status');
        });

        Schema::create('report_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('report_id')->constrained('reports')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->text('body');
            $table->json('translations')->nullable();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->json('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
        Schema::dropIfExists('report_messages');

        Schema::table('reports', function (Blueprint $table): void {
            $table->dropColumn('last_reply_at');
        });
    }
};
