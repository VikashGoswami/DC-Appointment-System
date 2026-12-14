<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slot_rules', function (Blueprint $table): void {
            $table->id();
            $table->string('meeting_type', 20);
            $table->unsignedTinyInteger('weekday');
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('duration_min');
            $table->unsignedSmallInteger('buffer_min')->default(0);
            $table->unsignedSmallInteger('max_per_day')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['meeting_type', 'weekday', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slot_rules');
    }
};
