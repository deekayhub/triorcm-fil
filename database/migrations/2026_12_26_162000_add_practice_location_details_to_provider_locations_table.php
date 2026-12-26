<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('provider_locations', function (Blueprint $table) {
            $table->string('name')->nullable()->after('provider_id');
            $table->boolean('telehealth')->default(false)->after('fax');
            $table->json('office_hours')->nullable()->after('telehealth');
        });
    }

    public function down(): void
    {
        Schema::table('provider_locations', function (Blueprint $table) {
            $table->dropColumn(['name', 'telehealth', 'office_hours']);
        });
    }
};
