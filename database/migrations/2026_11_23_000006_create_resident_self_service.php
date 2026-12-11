<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'profile_updated_once')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('profile_updated_once')->default(false);
            });
        }

        Schema::table('finance_entries', function (Blueprint $table) {
            $table->string('payment_reference')->nullable();
            $table->string('proof_path')->nullable();
        });

        Schema::table('community_cases', function (Blueprint $table) {
            $table->string('guest_phone', 30)->nullable();
            $table->timestamp('guest_arrived_at')->nullable();
            $table->timestamp('guest_departure_at')->nullable();
        });

        Schema::create('profile_change_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('rw_number', 3)->nullable()->index();
            $table->string('rt_number', 3)->nullable()->index();
            $table->json('requested_fields');
            $table->text('reason');
            $table->string('status')->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profile_change_requests');
        Schema::table('community_cases', function (Blueprint $table) {
            $table->dropColumn(['guest_phone', 'guest_arrived_at', 'guest_departure_at']);
        });
        Schema::table('finance_entries', function (Blueprint $table) {
            $table->dropColumn(['payment_reference', 'proof_path']);
        });
        if (Schema::hasColumn('users', 'profile_updated_once')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('profile_updated_once');
            });
        }
    }
};
