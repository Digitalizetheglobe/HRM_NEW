<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('project_daily_updates') && !Schema::hasColumn('project_daily_updates', 'attachments')) {
            Schema::table('project_daily_updates', function (Blueprint $table) {
                $table->json('attachments')->nullable()->after('comment');
            });
        }

        if (Schema::hasTable('general_daily_tasks') && !Schema::hasColumn('general_daily_tasks', 'attachments')) {
            Schema::table('general_daily_tasks', function (Blueprint $table) {
                $table->json('attachments')->nullable()->after('task_description');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('project_daily_updates') && Schema::hasColumn('project_daily_updates', 'attachments')) {
            Schema::table('project_daily_updates', function (Blueprint $table) {
                $table->dropColumn('attachments');
            });
        }

        if (Schema::hasTable('general_daily_tasks') && Schema::hasColumn('general_daily_tasks', 'attachments')) {
            Schema::table('general_daily_tasks', function (Blueprint $table) {
                $table->dropColumn('attachments');
            });
        }
    }
};
