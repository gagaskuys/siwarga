<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cameras', function (Blueprint $table) {
            $table->unsignedBigInteger('recorder_pid')->nullable();
            $table->string('recorder_status', 24)->default('stopped');
            $table->text('recorder_error')->nullable();
            $table->timestamp('recording_started_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('cameras', function (Blueprint $table) {
            $table->dropColumn(['recorder_pid', 'recorder_status', 'recorder_error', 'recording_started_at']);
        });
    }
};
