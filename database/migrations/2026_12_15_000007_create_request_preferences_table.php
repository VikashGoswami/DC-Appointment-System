<?php

use App\Enums\PreferenceState;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('request_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('appointment_request_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('priority');
            $table->date('preferred_date');
            $table->time('preferred_start');
            $table->time('preferred_end');
            $table->string('state', 20)->default(PreferenceState::Open->value);
            $table->timestamps();

            $table->unique(['appointment_request_id', 'priority']);
            $table->unique(['appointment_request_id', 'preferred_date']);
            $table->index('preferred_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('request_preferences');
    }
};
