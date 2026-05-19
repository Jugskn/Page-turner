<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audits', function (Blueprint $table) {
            if (! Schema::hasColumn('audits', 'checksum')) {
                $table->string('checksum', 64)->nullable()->after('tags');
            }
        });

        Schema::create('scheduled_task_logs', function (Blueprint $table) {
            $table->id();
            $table->string('command');
            $table->string('status');
            $table->text('output')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();

            $table->index(['command', 'created_at']);
        });

        Schema::create('backup_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status');
            $table->string('backup_path')->nullable();
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('api_rate_limit_violations', function (Blueprint $table) {
            $table->id();
            $table->string('limiter');
            $table->string('route')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_rate_limit_violations');
        Schema::dropIfExists('backup_runs');
        Schema::dropIfExists('scheduled_task_logs');

        Schema::table('audits', function (Blueprint $table) {
            if (Schema::hasColumn('audits', 'checksum')) {
                $table->dropColumn('checksum');
            }
        });
    }
};
