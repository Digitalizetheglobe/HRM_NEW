<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fcm_tokens')) {
            Schema::create('fcm_tokens', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->string('token', 512)->unique();
                $table->string('device_type', 50)->default('android');
                $table->timestamps();

                $table->foreign('user_id')
                    ->references('id')
                    ->on('users')
                    ->onDelete('cascade');
            });
        }

        if (Schema::hasColumn('users', 'device_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('device_token', 512)->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fcm_tokens');
    }
};

