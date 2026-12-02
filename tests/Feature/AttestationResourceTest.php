<?php

namespace Tests\Feature;

use App\Enums\AttestationStatus;
use App\Filament\Resources\Attestations\Pages\CreateAttestation;
use App\Filament\Resources\Attestations\Pages\EditAttestation;
use App\Filament\Resources\Attestations\Pages\ListAttestations;
use App\Models\Attestation;
use App\Models\Provider;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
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
}
