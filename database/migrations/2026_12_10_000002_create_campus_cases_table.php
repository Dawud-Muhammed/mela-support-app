<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campus_cases', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('access_code_hash');
            $table->string('pathway')->default('union')->index(); // union | independent
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('subject');
            $table->text('description');
            $table->date('incident_date')->nullable();
            $table->string('location')->nullable();
            $table->boolean('is_anonymous')->default(true);
            $table->boolean('is_sensitive')->default(false)->index();
            $table->string('reporter_type')->nullable(); // student | staff
            $table->string('reporter_name')->nullable();
            $table->string('reporter_id_number')->nullable();
            $table->string('reporter_department')->nullable();
            $table->string('reporter_contact')->nullable();
            $table->string('status')->default('new')->index(); // new, under_review, sent_to_office, waiting_for_info, resolved
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referred_office')->nullable();
            $table->string('referred_contact')->nullable();
            $table->timestamp('referred_at')->nullable();
            $table->timestamp('next_follow_up_at')->nullable()->index();
            $table->text('resolution_summary')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('telegram_status')->default('not_applicable')->index(); // pending, sent, failed, not_applicable
            $table->unsignedInteger('telegram_attempts')->default(0);
            $table->text('telegram_last_error')->nullable();
            $table->timestamp('telegram_last_attempted_at')->nullable();
            $table->timestamp('telegram_sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('campus_cases');
    }
};
