<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('master_options', 'sort_order')) {
            Schema::table('master_options', function (Blueprint $table) {
                $table->dropIndex(['group', 'is_active', 'sort_order']);
                $table->dropColumn('sort_order');
            });
        }

        $groups = [
            'payer_type' => [
                'commercial' => 'Commercial',
                'medicare' => 'Medicare',
                'medicaid' => 'Medicaid',
                'marketplace' => 'Marketplace',
                'other' => 'Other',
            ],
            'practice_type' => [
                'solo' => 'Solo',
                'group' => 'Group',
                'hospital' => 'Hospital',
            ],
            'report_type' => [
                'provider_pipeline' => 'Provider pipeline',
                'enrollment_pipeline' => 'Enrollment pipeline',
                'payer_turnaround' => 'Payer turnaround',
                'approval_rate' => 'Approval rate',
                'expiring_documents' => 'Expiring documents',
                'attestation_compliance' => 'Attestation compliance',
                'specialist_workload' => 'Specialist workload',
            ],
            'task_priority' => [
                'low' => 'Low',
                'medium' => 'Medium',
                'high' => 'High',
                'urgent' => 'Urgent',
            ],
        ];

        $now = now();
        $rows = [];

        foreach ($groups as $group => $options) {
            foreach ($options as $value => $name) {
                $rows[] = [
                    'group' => $group,
                    'name' => $name,
                    'value' => $value,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('master_options')->insertOrIgnore($rows);
        }
    }

    public function down(): void
    {
        DB::table('master_options')->whereIn('group', ['payer_type', 'practice_type', 'report_type', 'task_priority'])->delete();
    }
};
