<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('community_posts', 'rw_number')) {
            Schema::table('community_posts', function (Blueprint $table) {
                $table->string('rw_number', 3)->nullable()->index();
            });
        }

        if (! Schema::hasColumn('community_cases', 'handler_note')) {
            Schema::table('community_cases', function (Blueprint $table) {
                $table->text('handler_note')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('community_posts', 'rw_number')) {
            Schema::table('community_posts', function (Blueprint $table) {
                $table->dropIndex(['rw_number']);
                $table->dropColumn('rw_number');
            });
        }

        if (Schema::hasColumn('community_cases', 'handler_note')) {
            Schema::table('community_cases', function (Blueprint $table) {
                $table->dropColumn('handler_note');
            });
        }
    }
};
