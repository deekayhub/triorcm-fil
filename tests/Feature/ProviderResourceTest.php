<?php

namespace Tests\Feature;

use App\Enums\AttestationStatus;
use App\Enums\LicenseType;
use App\Enums\ProviderStatus;
use App\Enums\WorkHistoryType;
use App\Filament\Resources\Providers\Csv\ProviderCsv;
use App\Filament\Resources\Providers\Pages\CreateProvider;
use App\Filament\Resources\Providers\Pages\EditProvider;
use App\Filament\Resources\Providers\Pages\ListProviders;
use App\Filament\Resources\Providers\Pages\ViewProvider;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Enrollment;
use App\Models\Payer;
use App\Models\Practice;
use App\Models\Provider;
use App\Models\ProviderLicense;
use App\Models\ProviderLocation;
use App\Models\ProviderWorkHistory;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProviderResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a panel user that passes the role-based provider policies.
     */
    private function createUserWithRole(string $role = 'Super Admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    /**
     * Build a CSV row containing every export column.
     *
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function csvRow(array $overrides = []): array
    {
        $row = array_merge(array_fill_keys(ProviderCsv::columns(), ''), [
            'first_name' => 'John',
            'last_name' => 'Importer',
            'npi' => '1112223334',
            'primary_email' => 'john@example.com',
            'phone' => '555-000-1111',
            'date_of_birth' => '1990-01-01',
            'ssn_last4' => '1234',
            'practice' => 'Import Target Clinic',
        ]);

        return array_merge($row, $overrides);
    }

    public function test_provider_list_page_renders_for_authorized_users(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create([
            'first_name' => 'Zora',
            'middle_name' => null,
            'last_name' => 'Hale',
            'suffix' => null,
        ]);

        $this->actingAs($user)
            ->get('/admin/providers')
            ->assertOk()
            ->assertSee('Zora Hale');

        Livewire::test(ListProviders::class)
            ->assertTableColumnExists('full_name')
            ->assertTableColumnExists('status')
            ->assertTableColumnDoesNotExist('attestation_due_at')
            ->assertTableColumnDoesNotExist('documents_complete')
            ->assertTableColumnDoesNotExist('assignedUser.name');
    }

    public function test_provider_table_lists_every_record_with_default_filters(): void
    {
        $user = $this->createUserWithRole();
        $providers = Provider::factory()->count(3)->create();

        $this->actingAs($user);

        Livewire::test(ListProviders::class)
            ->assertCanSeeTableRecords($providers)
            ->assertCountTableRecords(3);
    }

    public function test_creating_a_provider_requires_a_valid_ten_digit_npi(): void
    {
        $user = $this->createUserWithRole();
        $practice = Practice::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateProvider::class)
            ->fillForm([
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'date_of_birth' => '1985-12-10',
                'ssn_last4' => '4321',
                'npi' => '12345',
                'primary_email' => 'ada@example.com',
                'phone' => '555-0100',
                'practice_id' => $practice->id,
                'licenses' => [],
                'locations' => [],
                'workHistory' => [],
                'specialties' => [],
            ])
            ->call('create')
            ->assertHasFormErrors(['npi']);

        $this->assertDatabaseCount('providers', 0);
    }

    public function test_creating_a_provider_persists_encrypted_sensitive_fields(): void
    {
        $user = $this->createUserWithRole();
        $practice = Practice::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateProvider::class)
            ->fillForm([
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'date_of_birth' => '1815-12-10',
                'ssn_last4' => '4321',
                'npi' => '1234567890',
                'caqh_username' => 'ada.caqh',
                'caqh_password' => 'CaqhSecret!2026',
                'primary_email' => 'ada@example.com',
                'phone' => '555-0100',
                'status' => ProviderStatus::Active->value,
                'practice_id' => $practice->id,
                // Clear the repeater's default empty item so it doesn't fail required validation.
                'licenses' => [],
                'locations' => [],
                'workHistory' => [],
                'specialties' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $provider = Provider::query()->where('npi', '1234567890')->firstOrFail();

        $this->assertSame('Ada', $provider->first_name);
        $this->assertSame(ProviderStatus::Active, $provider->status);
        $this->assertSame($practice->id, $provider->practice_id);
        $this->assertSame('ada.caqh', $provider->caqh_username);
        $this->assertSame('CaqhSecret!2026', $provider->caqh_password);

        $raw = DB::table('providers')->where('id', $provider->id)->first();

        $this->assertNotSame('1815-12-10', $raw->date_of_birth, 'DOB must be encrypted at rest.');
        $this->assertNotSame('4321', $raw->ssn_last4, 'SSN last 4 must be encrypted at rest.');
        $this->assertSame('ada.caqh', $raw->caqh_username);
        $this->assertNotSame('CaqhSecret!2026', $raw->caqh_password, 'CAQH password must be encrypted at rest.');
    }

    public function test_caqh_password_is_never_exposed_in_provider_view_csv_or_audit_log(): void
    {
        $user = $this->createUserWithRole();
        $practice = Practice::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateProvider::class)
            ->fillForm([
                'first_name' => 'Zora',
                'last_name' => 'Hale',
                'date_of_birth' => '1985-12-10',
                'ssn_last4' => '4321',
                'npi' => '9876543210',
                'caqh_username' => 'caqh.user',
                'caqh_password' => 'SuperSecretCaqh!99',
                'primary_email' => 'zora@example.com',
                'phone' => '555-0100',
                'status' => ProviderStatus::Active->value,
                'practice_id' => $practice->id,
                'licenses' => [],
                'locations' => [],
                'workHistory' => [],
                'specialties' => [],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $provider = Provider::query()->where('npi', '9876543210')->firstOrFail();

        Livewire::test(ViewProvider::class, ['record' => $provider->getKey()])
            ->assertSee('CAQH username')
            ->assertSee('caqh.user')
            ->assertDontSee('SuperSecretCaqh!99');

        $csv = ProviderCsv::toCsv([$provider]);

        $this->assertStringContainsString('caqh_username', $csv);
        $this->assertStringContainsString('caqh.user', $csv);
        $this->assertStringNotContainsString('caqh_password', $csv);
        $this->assertStringNotContainsString('SuperSecretCaqh!99', $csv);

        $loggedProperties = Activity::query()
            ->where('subject_type', Provider::class)
            ->where('subject_id', $provider->id)
            ->get()
            ->map(fn (Activity $activity): string => (string) json_encode($activity->properties))
            ->implode(' ');

        $this->assertStringContainsString('Zora', $loggedProperties);
        $this->assertStringNotContainsString('SuperSecretCaqh!99', $loggedProperties);
    }

    public function test_editing_a_provider_keeps_caqh_password_when_left_blank(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create([
            'caqh_password' => 'OriginalCaqh!Secret',
        ]);

        $this->actingAs($user);

        Livewire::test(EditProvider::class, ['record' => $provider->getKey()])
            ->assertFormSet(['caqh_password' => ''])
            ->fillForm(['first_name' => 'Updated'])
            ->call('save')
            ->assertHasNoFormErrors();

        $provider->refresh();

        $this->assertSame('Updated', $provider->first_name);
        $this->assertSame('OriginalCaqh!Secret', $provider->caqh_password);
    }

    public function test_editing_a_provider_saves_changes(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create(['first_name' => 'Before']);

        $this->actingAs($user);

        Livewire::test(EditProvider::class, ['record' => $provider->getKey()])
            ->fillForm(['first_name' => 'After'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('providers', [
            'id' => $provider->id,
            'first_name' => 'After',
        ]);
    }

    public function test_creating_a_provider_saves_multiple_specialties_with_columns(): void
    {
        $user = $this->createUserWithRole();
        $practice = Practice::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateProvider::class)
            ->fillForm([
                'first_name' => 'Ada',
                'last_name' => 'Lovelace',
                'date_of_birth' => '1985-12-10',
                'ssn_last4' => '4321',
                'npi' => '1111111111',
                'primary_email' => 'ada@example.com',
                'phone' => '555-0100',
                'status' => ProviderStatus::Active->value,
                'practice_id' => $practice->id,
                'licenses' => [],
                'locations' => [],
                'workHistory' => [],
                'specialties' => [
                    [
                        'specialty' => 'Cardiology',
                        'is_primary' => true,
                        'taxonomy_code' => '207K00000X',
                        'board_certified' => true,
                    ],
                    [
                        'specialty' => 'Internal Medicine',
                        'is_primary' => false,
                        'taxonomy_code' => '207R00000X',
                        'board_certified' => false,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $provider = Provider::query()->where('npi', '1111111111')->firstOrFail();
        $specialties = $provider->specialties()->get();

        $this->assertCount(2, $specialties);
        $this->assertSame('Cardiology', $specialties[0]->specialty);
        $this->assertTrue($specialties[0]->is_primary);
        $this->assertSame('207K00000X', $specialties[0]->taxonomy_code);
        $this->assertTrue($specialties[0]->board_certified);
        $this->assertSame('Internal Medicine', $specialties[1]->specialty);
        $this->assertFalse($specialties[1]->is_primary);
        $this->assertFalse($specialties[1]->board_certified);
    }

    public function test_editing_a_provider_updates_its_specialty_rows(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();
        $existing = $provider->specialties()->firstOrFail();

        $this->actingAs($user);

        Livewire::test(EditProvider::class, ['record' => $provider->getKey()])
            ->fillForm([
                'specialties' => [
                    [
                        'specialty' => 'Neurology',
                        'is_primary' => true,
                        'taxonomy_code' => '208N00000X',
                        'board_certified' => false,
                    ],
                    [
                        'specialty' => 'Pediatrics',
                        'is_primary' => false,
                        'taxonomy_code' => '208000000X',
                        'board_certified' => true,
                    ],
                ],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseCount('provider_specialties', 2);
        $this->assertDatabaseMissing('provider_specialties', ['id' => $existing->id]);
        $this->assertDatabaseHas('provider_specialties', [
            'provider_id' => $provider->id,
            'specialty' => 'Neurology',
            'is_primary' => 1,
        ]);
        $this->assertDatabaseHas('provider_specialties', [
            'provider_id' => $provider->id,
            'specialty' => 'Pediatrics',
            'board_certified' => true,
        ]);
    }

    public function test_view_page_displays_multiple_specialties(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();

        $provider->specialties()->delete();
        $provider->specialties()->create([
            'specialty' => 'Cardiology',
            'is_primary' => true,
            'taxonomy_code' => '207K00000X',
            'board_certified' => true,
        ]);
        $provider->specialties()->create([
            'specialty' => 'Pediatrics',
            'is_primary' => false,
        ]);

        $this->actingAs($user);

        Livewire::test(ViewProvider::class, ['record' => $provider->getKey()])
            ->assertSee('Cardiology')
            ->assertSee('Pediatrics')
            ->assertSee('207K00000X');
    }

    public function test_specialty_filter_and_search_match_any_specialty_row(): void
    {
        $user = $this->createUserWithRole();

        $cardiology = Provider::factory()->create();
        $cardiology->specialties()->delete();
        $cardiology->specialties()->create(['specialty' => 'Family Medicine', 'is_primary' => true]);
        $cardiology->specialties()->create(['specialty' => 'Cardiology', 'is_primary' => false]);

        $pediatrics = Provider::factory()->create();
        $pediatrics->specialties()->delete();
        $pediatrics->specialties()->create(['specialty' => 'Pediatrics', 'is_primary' => true]);

        $this->actingAs($user);

        Livewire::test(ListProviders::class)
            ->filterTable('specialty', 'Cardiology')
            ->assertCanSeeTableRecords([$cardiology])
            ->assertCanNotSeeTableRecords([$pediatrics]);

        Livewire::test(ListProviders::class)
            ->searchTable('Cardiology')
            ->assertCanSeeTableRecords([$cardiology])
            ->assertCanNotSeeTableRecords([$pediatrics]);
    }

    public function test_csv_export_and_import_preserve_multiple_specialties(): void
    {
        $practice = Practice::factory()->create(['name' => 'Specialty Clinic']);
        $provider = Provider::factory()->create(['practice_id' => $practice->id]);

        $provider->specialties()->delete();
        $provider->specialties()->create([
            'specialty' => 'Cardiology',
            'is_primary' => true,
            'taxonomy_code' => '207K00000X',
        ]);
        $provider->specialties()->create(['specialty' => 'Internal Medicine', 'is_primary' => false]);
        $provider->specialties()->create(['specialty' => 'Pediatrics', 'is_primary' => false]);

        $csv = ProviderCsv::toCsv([$provider]);

        $this->assertStringContainsString('Cardiology;Internal Medicine;Pediatrics', $csv);

        $path = tempnam(sys_get_temp_dir(), 'providers');

        file_put_contents($path, str_replace(
            [$provider->npi, $provider->primary_email],
            ['9998887776', 'imported@example.com'],
            $csv,
        ));

        $result = ProviderCsv::import($path);

        unlink($path);

        $this->assertSame(1, $result['created']);
        $this->assertSame([], $result['errors']);

        $imported = Provider::query()->where('npi', '9998887776')->firstOrFail();
        $specialties = $imported->specialties()->get();

        $this->assertSame(['Cardiology', 'Internal Medicine', 'Pediatrics'], $specialties->pluck('specialty')->all());
        $this->assertSame('207K00000X', $specialties->first()->taxonomy_code);
        $this->assertTrue($specialties->first()->is_primary);
    }

    public function test_view_page_displays_every_profile_tab(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create([
            'first_name' => 'Zora',
            'middle_name' => null,
            'last_name' => 'Hale',
            'suffix' => null,
            'ssn_last4' => '4321',
        ]);

        $this->actingAs($user);

        Livewire::test(ViewProvider::class, ['record' => $provider->getKey()])
            ->assertSee('Basic Info')
            ->assertSee('Specialties')
            ->assertSee('Licenses and IDs')
            ->assertSee('Practice Locations')
            ->assertSee('Education and Work History')
            ->assertSee('Documents')
            ->assertSee('Enrollments')
            ->assertSee('Notes and Activity')
            ->assertSee('Zora')
            ->assertSee('Hale')
            ->assertSee($provider->npi);
    }

    public function test_view_page_renders_relational_profile_tables(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create();

        ProviderLicense::factory()->create([
            'provider_id' => $provider->id,
            'type' => LicenseType::StateLicense,
            'number' => 'CA-123456',
            'state' => 'CA',
        ]);

        ProviderLocation::factory()->create([
            'provider_id' => $provider->id,
            'address_line1' => '100 Main Street',
            'city' => 'Springfield',
        ]);

        ProviderWorkHistory::factory()->create([
            'provider_id' => $provider->id,
            'type' => WorkHistoryType::Education,
            'institution' => 'Hopkins Medical School',
        ]);

        Document::factory()->create([
            'provider_id' => $provider->id,
            'file_name' => 'board-certificate.pdf',
        ]);

        $payer = Payer::factory()->create(['name' => 'Aetna Health']);

        Enrollment::factory()->create([
            'provider_id' => $provider->id,
            'payer_id' => $payer->id,
            'reference_no' => 'ENR-99887',
        ]);

        $this->actingAs($user);

        Livewire::test(ViewProvider::class, ['record' => $provider->getKey()])
            ->assertSee('CA-123456')
            ->assertSee('100 Main Street')
            ->assertSee('Hopkins Medical School')
            ->assertSee('board-certificate.pdf')
            ->assertSee('Aetna Health')
            ->assertSee('ENR-99887');
    }

    public function test_mark_attested_action_sets_dates_and_logs_attestation(): void
    {
        $user = $this->createUserWithRole();

        Setting::set('attestation.cycle_days', 90);

        $provider = Provider::factory()->create([
            'attested_at' => null,
            'attestation_due_at' => null,
        ]);

        $this->actingAs($user);

        Livewire::test(ListProviders::class)
            ->callTableAction('markAttested', $provider);

        $provider->refresh();

        $this->assertSame(today()->toDateString(), $provider->attested_at->toDateString());
        $this->assertSame(today()->addDays(90)->toDateString(), $provider->attestation_due_at->toDateString());

        $attestation = Attestation::query()->where('provider_id', $provider->id)->sole();

        $this->assertSame(today()->toDateString(), $attestation->attested_at->toDateString());
        $this->assertSame(today()->addDays(90)->toDateString(), $attestation->due_at->toDateString());
        $this->assertSame($user->id, $attestation->attested_by);
        $this->assertSame(AttestationStatus::Current, $attestation->status);
    }

    public function test_soft_deleted_providers_can_be_restored_with_the_trashed_filter(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();

        $this->actingAs($user);

        Livewire::test(ListProviders::class)
            ->callTableAction('delete', $provider);

        $this->assertSoftDeleted('providers', ['id' => $provider->id]);

        Livewire::test(ListProviders::class)
            ->filterTable('trashed', 'only')
            ->assertCanSeeTableRecords([$provider])
            ->callTableAction('restore', $provider);

        $this->assertDatabaseHas('providers', [
            'id' => $provider->id,
            'deleted_at' => null,
        ]);
    }

    public function test_status_filter_limits_the_table_to_matching_providers(): void
    {
        $user = $this->createUserWithRole();

        $active = Provider::factory()->create(['status' => ProviderStatus::Active]);
        $inactive = Provider::factory()->create(['status' => ProviderStatus::Inactive]);

        $this->actingAs($user);

        Livewire::test(ListProviders::class)
            ->filterTable('status', ProviderStatus::Active->value)
            ->assertCanSeeTableRecords([$active])
            ->assertCanNotSeeTableRecords([$inactive]);
    }

    public function test_license_state_filter_only_applies_once_chosen(): void
    {
        $user = $this->createUserWithRole();

        $california = Provider::factory()->create();
        ProviderLicense::factory()->create(['provider_id' => $california->id, 'state' => 'CA']);

        $texas = Provider::factory()->create();
        ProviderLicense::factory()->create(['provider_id' => $texas->id, 'state' => 'TX']);

        $this->actingAs($user);

        // An untouched filter must not hide any rows.
        Livewire::test(ListProviders::class)
            ->assertCanSeeTableRecords([$california, $texas])
            ->filterTable('license_state', 'CA')
            ->assertCanSeeTableRecords([$california])
            ->assertCanNotSeeTableRecords([$texas]);
    }

    public function test_bulk_actions_assign_a_specialist_and_change_status(): void
    {
        $user = $this->createUserWithRole();
        $specialist = User::factory()->create(['is_active' => true]);

        $first = Provider::factory()->create(['status' => ProviderStatus::Active]);
        $second = Provider::factory()->create(['status' => ProviderStatus::Active]);

        $this->actingAs($user);

        Livewire::test(ListProviders::class)
            ->callTableBulkAction('assignSpecialist', [$first, $second], [
                'assigned_user_id' => $specialist->id,
            ])
            ->callTableBulkAction('changeStatus', [$first, $second], [
                'status' => ProviderStatus::Inactive->value,
            ]);

        $this->assertSame($specialist->id, $first->refresh()->assigned_user_id);
        $this->assertSame($specialist->id, $second->refresh()->assigned_user_id);
        $this->assertSame(ProviderStatus::Inactive, $first->refresh()->status);
        $this->assertSame(ProviderStatus::Inactive, $second->refresh()->status);
    }

    public function test_csv_export_includes_the_header_and_every_provider_row(): void
    {
        $provider = Provider::factory()->create([
            'first_name' => 'Export',
            'middle_name' => null,
            'last_name' => 'Me',
            'suffix' => null,
        ]);

        $csv = ProviderCsv::toCsv([$provider]);

        $lines = array_values(array_filter(
            explode("\n", $csv),
            fn (string $line): bool => trim($line) !== '',
        ));

        $this->assertSame(implode(',', ProviderCsv::columns()), $lines[0]);
        $this->assertCount(2, $lines);
        $this->assertStringContainsString('Export', $lines[1]);
        $this->assertStringContainsString($provider->npi, $csv);
        $this->assertStringContainsString($provider->practice->name, $csv);
    }

    public function test_csv_import_creates_valid_rows_and_reports_skipped_ones(): void
    {
        $practice = Practice::factory()->create(['name' => 'Import Target Clinic']);

        $valid = $this->csvRow();
        $badNpi = $this->csvRow(['first_name' => 'Bad', 'npi' => '12345']);
        $unknownPractice = $this->csvRow(['first_name' => 'Ghost', 'practice' => 'Missing Clinic']);

        $path = tempnam(sys_get_temp_dir(), 'providers');

        file_put_contents($path, implode("\n", [
            implode(',', ProviderCsv::columns()),
            implode(',', $valid),
            implode(',', $badNpi),
            implode(',', $unknownPractice),
        ]));

        $result = ProviderCsv::import($path);

        unlink($path);

        $this->assertSame(1, $result['created']);
        $this->assertCount(2, $result['errors']);
        $this->assertStringContainsString('NPI must be exactly 10 digits', implode(' ', $result['errors']));
        $this->assertStringContainsString('unknown practice', implode(' ', $result['errors']));

        $imported = Provider::query()->where('npi', '1112223334')->firstOrFail();

        $this->assertSame('John', $imported->first_name);
        $this->assertSame($practice->id, $imported->practice_id);

        $raw = DB::table('providers')->where('id', $imported->id)->first();

        $this->assertNotSame('1990-01-01', $raw->date_of_birth, 'Imported DOB must be encrypted at rest.');
        $this->assertNotSame('1234', $raw->ssn_last4, 'Imported SSN last 4 must be encrypted at rest.');
    }

    public function test_users_without_a_role_are_denied_access_to_providers(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/providers')->assertForbidden();
    }

    public function test_read_only_users_can_view_but_not_create_providers(): void
    {
        $user = $this->createUserWithRole('Read-only');
        Provider::factory()->create();

        $this->actingAs($user)->get('/admin/providers')->assertOk();
        $this->actingAs($user)->get('/admin/providers/create')->assertForbidden();
    }
}
