<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['finance_entries', 'finance_reports', 'letter_requests', 'community_cases', 'community_posts'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'rt_number')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->string('rt_number', 3)->nullable()->index();
                });
            }
        }
    }

    public function down(): void
    {
        foreach (['finance_entries', 'finance_reports', 'letter_requests', 'community_cases', 'community_posts'] as $tableName) {
            if (Schema::hasColumn($tableName, 'rt_number')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropIndex(['rt_number']);
                    $table->dropColumn('rt_number');
                });
            }
        }
    }
};
