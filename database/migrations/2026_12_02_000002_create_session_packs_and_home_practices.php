<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('total_sessions');
            $table->unsignedInteger('remaining_sessions');
            $table->decimal('amount', 10, 2)->default(0);
            $table->string('status', 30)->default('active');
            $table->date('purchased_at');
            $table->date('expires_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('home_practices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->string('video_url')->nullable();
            $table->string('frequency', 50)->default('Daily');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('home_practice_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('home_practice_id')->constrained('home_practices')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('logged_date');
            $table->boolean('completed')->default(true);
            $table->text('parent_notes')->nullable();
            $table->foreignId('logged_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['home_practice_id', 'logged_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_practice_logs');
        Schema::dropIfExists('home_practices');
        Schema::dropIfExists('session_packs');
    }
};
