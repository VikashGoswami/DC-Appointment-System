<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_request_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('request_preference_id')->nullable()->constrained('request_preferences')->nullOnDelete();
            $table->string('meeting_type', 20);
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('meeting_link', 500)->nullable();
            $table->string('google_event_id')->nullable();
            $table->timestamp('link_expires_at')->nullable();
            $table->string('location')->nullable();
            $table->string('token_no', 30)->nullable();
            $table->boolean('is_override')->default(false);
            $table->string('override_reason')->nullable();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reminded_1d_at')->nullable();
            $table->timestamp('reminded_2h_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('no_show_at')->nullable();
            $table->timestamps();

            $table->unique(['slot_date', 'start_time']);
            $table->index(['slot_date', 'meeting_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
