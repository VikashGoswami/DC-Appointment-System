<?php

use App\Enums\ProposalResponse;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slot_proposals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_request_id')->constrained()->cascadeOnDelete();
            $table->string('meeting_type', 20);
            $table->date('slot_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->text('reason')->nullable();
            $table->string('token', 64)->unique();
            $table->string('response', 20)->default(ProposalResponse::Pending->value);
            $table->timestamp('expires_at');
            $table->timestamp('responded_at')->nullable();
            $table->foreignId('proposed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['appointment_request_id', 'response']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_proposals');
    }
};
