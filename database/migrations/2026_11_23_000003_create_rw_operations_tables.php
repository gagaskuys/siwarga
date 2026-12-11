<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('community_posts', function (Blueprint $table) {
            $table->boolean('is_urgent')->default(false);
            $table->string('approval_status')->default('approved');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
        });

        Schema::create('finance_entries', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('entry_type')->default('iuran');
            $table->unsignedBigInteger('amount');
            $table->string('period')->nullable();
            $table->string('rw_number', 3)->nullable()->index();
            $table->foreignId('resident_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->string('receipt_number')->nullable()->unique();
            $table->text('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('finance_reports', function (Blueprint $table) {
            $table->id();
            $table->string('period');
            $table->string('rw_number', 3)->nullable()->index();
            $table->unsignedBigInteger('total_income')->default(0);
            $table->unsignedBigInteger('total_expense')->default(0);
            $table->text('summary')->nullable();
            $table->string('status')->default('pending');
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('requester_id')->constrained('users')->cascadeOnDelete();
            $table->string('letter_type');
            $table->text('purpose');
            $table->string('rw_number', 3)->nullable()->index();
            $table->string('status')->default('pending');
            $table->string('letter_number')->nullable();
            $table->string('verification_code')->nullable()->unique();
            $table->foreignId('signed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('signed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });

        Schema::create('community_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_type')->default('laporan');
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('location')->nullable();
            $table->string('rw_number', 3)->nullable()->index();
            $table->string('severity')->default('normal');
            $table->string('guest_name')->nullable();
            $table->string('guest_id_number')->nullable();
            $table->string('guest_destination')->nullable();
            $table->foreignId('reporter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default('open');
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('community_cases');
        Schema::dropIfExists('letter_requests');
        Schema::dropIfExists('finance_reports');
        Schema::dropIfExists('finance_entries');
        Schema::table('community_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['is_urgent', 'approval_status', 'approved_at']);
        });
    }
};
