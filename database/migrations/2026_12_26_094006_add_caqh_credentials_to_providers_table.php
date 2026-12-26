<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->string('caqh_username')->nullable()->after('caqh_id');
            $table->text('caqh_password')->nullable()->after('caqh_username'); // encrypted cast
        });
    }

    public function down(): void
    {
        Schema::table('providers', function (Blueprint $table) {
            $table->dropColumn(['caqh_username', 'caqh_password']);
        });
    }
};
