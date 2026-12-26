<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->renameColumn('stage', 'status');
            $table->dropForeign(['assigned_user_id']);
            $table->dropColumn('assigned_user_id');
            $table->renameColumn('reference_no', 'tracking_number');
            $table->date('re_credentialing_date')
                ->nullable()
                ->after('effective_date');
        });
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('re_credentialing_date');
            $table->renameColumn('tracking_number', 'reference_no');
            $table->foreignId('assigned_user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete()
                ->after('effective_date');
            $table->renameColumn('status', 'stage');
        });
    }
};
