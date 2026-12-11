<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik', 16)->nullable()->unique();
            $table->string('no_kk', 16)->nullable()->index();
            $table->string('status_tinggal')->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('wilayah')->nullable();
            $table->string('rt_number', 3)->nullable();
            $table->string('rw_number', 3)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['nik']);
            $table->dropIndex(['no_kk']);
            $table->dropColumn(['nik', 'no_kk', 'status_tinggal', 'phone', 'address', 'wilayah', 'rt_number', 'rw_number']);
        });
    }
};
