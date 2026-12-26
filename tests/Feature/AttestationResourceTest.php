<?php

namespace Tests\Feature;

use App\Enums\AttestationStatus;
use App\Filament\Resources\Attestations\Exports\AttestationExporter;
use App\Filament\Resources\Attestations\Pages\CreateAttestation;
use App\Filament\Resources\Attestations\Pages\EditAttestation;
use App\Filament\Resources\Attestations\Pages\ListAttestations;
use App\Models\Attestation;
use App\Models\Provider;
use App\Models\Setting;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AttestationResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a panel user that passes the role-based resource policies.
     */
    private function createUserWithRole(string $role = 'Super Admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_attestation_list_page_renders_records_and_status_labels(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create([
            'first_name' => 'Zora',
            'middle_name' => null,
            'last_name' => 'Hale',
            'suffix' => null,
        ]);

        $attestation = Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDays(3),
        ]);

        $this->actingAs($user)
            ->get('/admin/attestations')
            ->assertOk()
            ->assertSee('Zora Hale')
            ->assertSee('Overdue');

        Livewire::test(ListAttestations::class)
            ->assertCanSeeTableRecords([$attestation]);
    }

    public function test_creating_an_attestation_updates_the_provider_dates(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create([
            'attested_at' => null,
            'attestation_due_at' => null,
        ]);

        $this->actingAs($user);

        Livewire::test(CreateAttestation::class)
            ->fillForm([
                'provider_id' => $provider->id,
                'attested_at' => today()->toDateString(),
                'due_at' => today()->addDays(120)->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $attestation = Attestation::query()->where('provider_id', $provider->id)->sole();

        $this->assertSame(today()->toDateString(), $attestation->attested_at->toDateString());
        $this->assertSame(today()->addDays(120)->toDateString(), $attestation->due_at->toDateString());
        $this->assertSame($user->id, $attestation->attested_by);
        $this->assertSame(AttestationStatus::Current, $attestation->status);

        $provider->refresh();

        $this->assertSame(today()->toDateString(), $provider->attested_at->toDateString());
        $this->assertSame(today()->addDays(120)->toDateString(), $provider->attestation_due_at->toDateString());
    }

    public function test_editing_an_attestation_recalculates_status_and_updates_the_provider(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();

        $attestation = Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDays(5),
        ]);

        $this->assertSame(AttestationStatus::Overdue, $attestation->status);

        $this->actingAs($user);

        Livewire::test(EditAttestation::class, ['record' => $attestation->getKey()])
            ->assertFormSet([
                'provider_id' => $provider->id,
                'due_at' => today()->subDays(5)->toDateString(),
            ])
            ->fillForm([
                'due_at' => today()->addDays(90)->toDateString(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $attestation->refresh();

        $this->assertSame(today()->addDays(90)->toDateString(), $attestation->due_at->toDateString());
        $this->assertSame(AttestationStatus::Current, $attestation->status);
        $this->assertSame(today()->addDays(90)->toDateString(), $provider->refresh()->attestation_due_at->toDateString());
    }

    public function test_mark_attested_action_updates_the_record_and_provider(): void
    {
        $user = $this->createUserWithRole();

        Setting::set('attestation.cycle_days', 90);

        $provider = Provider::factory()->create();
        $attestation = Attestation::factory()->for($provider)->create([
            'attested_at' => null,
            'due_at' => today()->subDays(10),
            'attested_by' => null,
        ]);

        $this->actingAs($user);

        Livewire::test(ListAttestations::class)
            ->callTableAction('markAttested', $attestation);

        $attestation->refresh();

        $this->assertSame(today()->toDateString(), $attestation->attested_at->toDateString());
        $this->assertSame(today()->addDays(90)->toDateString(), $attestation->due_at->toDateString());
        $this->assertSame($user->id, $attestation->attested_by);
        $this->assertSame(AttestationStatus::Current, $attestation->status);

        $provider->refresh();

        $this->assertSame(today()->toDateString(), $provider->attested_at->toDateString());
        $this->assertSame(today()->addDays(90)->toDateString(), $provider->attestation_due_at->toDateString());
    }

    public function test_status_filter_limits_the_table_to_matching_records(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();

        $overdue = Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDay(),
        ]);

        $dueSoon = Attestation::factory()->for($provider)->create([
            'due_at' => today()->addDays(10),
        ]);

        $current = Attestation::factory()->for($provider)->create([
            'due_at' => today()->addDays(90),
        ]);

        $this->actingAs($user);

        Livewire::test(ListAttestations::class)
            ->filterTable('status', AttestationStatus::Overdue->value)
            ->assertCanSeeTableRecords([$overdue])
            ->assertCanNotSeeTableRecords([$dueSoon, $current]);
    }

    public function test_read_only_users_can_view_but_not_create_attestations(): void
    {
        $user = $this->createUserWithRole('Read-only');
        Attestation::factory()->create();

        $this->actingAs($user)->get('/admin/attestations')->assertOk();
        $this->actingAs($user)->get('/admin/attestations/create')->assertForbidden();
    }

    public function test_users_without_a_role_are_denied_access_to_attestations(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/admin/attestations')->assertForbidden();
    }

    public function test_attestation_notes_are_saved(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();

        $this->actingAs($user);

        Livewire::test(CreateAttestation::class)
            ->fillForm([
                'provider_id' => $provider->id,
                'attested_at' => today()->toDateString(),
                'due_at' => today()->addDays(120)->toDateString(),
                'notes' => 'Follow up required.',
                'profile' => 'Individual',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $attestation = Attestation::query()->where('provider_id', $provider->id)->sole();

        $this->assertSame('Follow up required.', $attestation->notes);
        $this->assertSame('Individual', $attestation->profile);
    }

    public function test_export_dispatches_an_xlsx_export_respecting_filters(): void
    {
        $user = $this->createUserWithRole();
        $provider = Provider::factory()->create();

        Attestation::factory()->for($provider)->create([
            'due_at' => today()->subDay(),
        ]);
        Attestation::factory()->for($provider)->create([
            'due_at' => today()->addDays(90),
        ]);

        $this->actingAs($user);

        $fake = ExportAction::fake();

        Livewire::test(ListAttestations::class)
            ->filterTable('status', AttestationStatus::Overdue->value)
            ->callTableAction('export');

        $fake->assertDispatched(AttestationExporter::class, function (
            Export $export,
            Builder $query,
            array $columnMap,
            array $options,
            array $formats,
            ?array $records,
        ): bool {
            return $formats === [ExportFormat::Xlsx]
                && $query->where('status', AttestationStatus::Overdue->value)->count() === 1;
        });

        $this->assertTrue(
            Activity::query()
                ->where('description', 'like', '%exported attestations XLSX%')
                ->exists(),
        );
    }

    public function test_export_download_returns_an_xlsx_file(): void
    {
        $user = $this->createUserWithRole();
        Attestation::factory()->create();

        $this->actingAs($user);

        Livewire::test(ListAttestations::class)
            ->callTableAction('export');

        $export = Export::query()->latest()->firstOrFail();

        $url = URL::signedRoute('filament.exports.download', [
            'authGuard' => 'web',
            'export' => $export->id,
            'format' => 'xlsx',
        ]);

        $response = $this->get($url);

        $response->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));

        ob_start();
        $response->sendContent();
        $xlsx = (string) ob_get_clean();

        $this->assertStringStartsWith('PK', $xlsx);
    }
}
