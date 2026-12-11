<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dues_programs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->text('description');
            $table->unsignedBigInteger('amount')->nullable();
            $table->string('rw_number', 3)->index();
            $table->string('rt_number', 3)->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('active')->index();
            $table->timestamps();
        });

        Schema::table('finance_entries', function (Blueprint $table) {
            $table->foreignId('dues_program_id')->nullable()->constrained('dues_programs')->nullOnDelete();
            $table->unique(['dues_program_id', 'resident_id'], 'finance_program_resident_unique');
        });
    }

    public function down(): void
    {
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->dropUnique('finance_program_resident_unique');
            $table->dropConstrainedForeignId('dues_program_id');
        });

        Schema::dropIfExists('dues_programs');
    }
};
