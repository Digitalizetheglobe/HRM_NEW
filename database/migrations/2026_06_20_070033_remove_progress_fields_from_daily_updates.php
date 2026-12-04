<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        if (! Schema::hasTable('project_daily_updates')) {
            return;
        }

        $columns = array_values(array_filter(
            ['progress_before', 'progress_after'],
            fn ($column) => Schema::hasColumn('project_daily_updates', $column)
        ));

        if ($columns === []) {
            return;
        }

        Schema::table('project_daily_updates', function (Blueprint $table) use ($columns) {
            $table->dropColumn($columns);
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('project_daily_updates', function (Blueprint $table) {
            $table->decimal('progress_before', 5, 2)->default(0);
            $table->decimal('progress_after', 5, 2)->default(0);
        });
    }
};
