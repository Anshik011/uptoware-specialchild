<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'two_factor_enabled')) {
                $table->boolean('two_factor_enabled')->default(false)->after('password');
            }
            if (!Schema::hasColumn('users', 'two_factor_code')) {
                $table->string('two_factor_code', 10)->nullable()->after('two_factor_enabled');
            }
            if (!Schema::hasColumn('users', 'two_factor_expires_at')) {
                $table->timestamp('two_factor_expires_at')->nullable()->after('two_factor_code');
            }
            if (!Schema::hasColumn('users', 'is_owner')) {
                $table->boolean('is_owner')->default(false)->after('role');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('remember_token');
            }
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 50);
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->text('description');
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index('action');
        });

        $softDeleteTables = [
            'enquiries',
            'students',
            'diagnostic_assessments',
            'iep_goals',
            'therapy_sessions',
            'daily_care_logs',
            'invoices',
        ];

        foreach ($softDeleteTables as $tbl) {
            if (Schema::hasTable($tbl) && !Schema::hasColumn($tbl, 'deleted_at')) {
                Schema::table($tbl, function (Blueprint $table) {
                    $table->softDeletes();
                });
            }
        }

        if (Schema::hasTable('therapy_sessions')) {
            Schema::table('therapy_sessions', function (Blueprint $table) {
                if (!Schema::hasColumn('therapy_sessions', 'session_room')) {
                    $table->string('session_room', 100)->nullable()->after('therapy_type');
                }
                if (!Schema::hasColumn('therapy_sessions', 'start_time')) {
                    $table->string('start_time', 10)->nullable()->after('session_date');
                }
                if (!Schema::hasColumn('therapy_sessions', 'end_time')) {
                    $table->string('end_time', 10)->nullable()->after('start_time');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
