<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->string('staff_recommendation', 20)->nullable()->after('admin_remark');
            $table->foreignId('recommended_preference_id')->nullable()->after('staff_recommendation')
                ->constrained('request_preferences')->nullOnDelete();
            $table->date('recommended_date')->nullable()->after('recommended_preference_id');
            $table->time('recommended_start')->nullable()->after('recommended_date');
            $table->time('recommended_end')->nullable()->after('recommended_start');
            $table->text('recommended_reason')->nullable()->after('recommended_end');
            $table->foreignId('recommended_by')->nullable()->after('recommended_reason')
                ->constrained('users')->nullOnDelete();
            $table->timestamp('recommended_at')->nullable()->after('recommended_by');

            $table->index('staff_recommendation');
        });
    }

    public function down(): void
    {
        Schema::table('appointment_requests', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('recommended_by');
            $table->dropConstrainedForeignId('recommended_preference_id');
            $table->dropIndex(['staff_recommendation']);
            $table->dropColumn([
                'staff_recommendation',
                'recommended_date',
                'recommended_start',
                'recommended_end',
                'recommended_reason',
                'recommended_at',
            ]);
        });
    }
};
