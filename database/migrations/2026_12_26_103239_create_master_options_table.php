<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('master_options', function (Blueprint $table) {
            $table->id();
            $table->string('group');
            $table->string('name');
            $table->string('value');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['group', 'value']);
            $table->unique(['group', 'name']);
            $table->index(['group', 'is_active', 'sort_order']);
        });

        $defaults = [
            'license_type' => [
                'state_license' => 'State License',
                'dea' => 'DEA',
                'cds' => 'CDS',
                'board_cert' => 'Board Cert',
                'other' => 'Other',
            ],
            'work_history_type' => [
                'education' => 'Education',
                'training' => 'Training',
                'employment' => 'Employment',
            ],
            'document_type' => [
                'medical_license' => 'Medical License',
                'license_document' => 'License Document',
                'dea_certificate' => 'DEA Certificate',
                'cds_certificate' => 'CDS Certificate',
                'npi_certificate' => 'NPI Certificate',
                'board_certificate' => 'Board Certificate',
                'malpractice_insurance' => 'Malpractice Insurance',
                'w9' => 'W-9',
                'cv' => 'CV',
                'contract' => 'Contract',
                'certification' => 'Certification',
                'identifier' => 'Identifier',
                'other' => 'Other',
            ],
            'specialty' => [
                'Family Medicine' => 'Family Medicine',
                'Internal Medicine' => 'Internal Medicine',
                'Pediatrics' => 'Pediatrics',
                'Cardiology' => 'Cardiology',
                'Orthopedics' => 'Orthopedics',
                'Dermatology' => 'Dermatology',
                'Psychiatry' => 'Psychiatry',
                'Neurology' => 'Neurology',
                'OB/GYN' => 'OB/GYN',
                'General Surgery' => 'General Surgery',
                'Emergency Medicine' => 'Emergency Medicine',
                'Geriatrics' => 'Geriatrics',
            ],
        ];

        $existing = [
            'license_type' => DB::table('provider_licenses')->distinct()->pluck('type'),
            'work_history_type' => DB::table('provider_work_histories')->distinct()->pluck('type'),
            'document_type' => DB::table('documents')->distinct()->pluck('type'),
            'specialty' => DB::table('provider_specialties')->distinct()->pluck('specialty'),
        ];

        $now = now();
        $rows = [];

        foreach ($defaults as $group => $options) {
            $sortOrder = 0;
            $usedNames = [];

            foreach ($options as $value => $name) {
                $rows[] = [
                    'group' => $group,
                    'name' => $name,
                    'value' => $value,
                    'sort_order' => $sortOrder++,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                $usedNames[$name] = true;
            }

            foreach ($existing[$group] as $value) {
                $value = (string) $value;

                if (isset($options[$value])) {
                    continue;
                }

                $name = Str::headline($value);

                if (isset($usedNames[$name])) {
                    $name .= ' ('.$value.')';
                }

                $usedNames[$name] = true;

                $rows[] = [
                    'group' => $group,
                    'name' => $name,
                    'value' => $value,
                    'sort_order' => $sortOrder++,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($rows !== []) {
            DB::table('master_options')->insert($rows);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_options');
    }
};
