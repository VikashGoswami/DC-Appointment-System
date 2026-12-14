<?php

use App\Enums\RequestStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('appointment_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('ref_no', 20)->unique();
            $table->string('meeting_type', 20);
            $table->string('status', 30)->default(RequestStatus::Pending->value);
            $table->foreignId('purpose_id')->constrained('purposes')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('email');
            $table->string('mobile', 20);
            $table->timestamp('email_verified_at')->nullable();
            $table->text('description');
            $table->string('document_path', 500)->nullable();
            $table->string('document_original_name')->nullable();
            $table->boolean('is_priority')->default(false);
            $table->string('priority_note')->nullable();
            $table->text('admin_remark')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->string('cancelled_by', 20)->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('locale', 5)->default('hi');
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['email', 'mobile']);
            $table->index(['is_priority', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('appointment_requests');
    }
};
