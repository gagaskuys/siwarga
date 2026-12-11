<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->string('snap_token')->nullable();
            $table->text('snap_redirect_url')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->dropColumn(['snap_token', 'snap_redirect_url']);
        });
    }
};
