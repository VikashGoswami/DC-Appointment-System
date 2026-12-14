<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blocked_dates', function (Blueprint $table): void {
            $table->id();
            $table->date('block_date');
            $table->time('from_time')->nullable();
            $table->time('to_time')->nullable();
            $table->string('meeting_type', 20)->nullable();
            $table->string('reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('block_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blocked_dates');
    }
};
