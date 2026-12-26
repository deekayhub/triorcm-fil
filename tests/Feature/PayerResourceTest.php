<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStage;
use App\Enums\PayerType;
use App\Filament\Resources\Payers\Pages\CreatePayer;
use App\Filament\Resources\Payers\Pages\EditPayer;
use App\Filament\Resources\Payers\Pages\ListPayers;
use App\Filament\Resources\Payers\RelationManagers\EnrollmentsRelationManager;
use App\Models\Enrollment;
use App\Models\Payer;
use App\Models\Provider;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class PayerResourceTest extends TestCase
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

    public function test_create_page_renders_the_full_payer_form(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user)
            ->get('/admin/payers/create')
            ->assertOk()
            ->assertSee('Payer details')
            ->assertSee('Requirements checklist');

        Livewire::test(CreatePayer::class)
            ->assertFormFieldExists('name')
            ->assertFormFieldExists('type')
            ->assertFormFieldExists('portal_url')
            ->assertFormFieldExists('contact_email')
            ->assertFormFieldExists('contact_phone')
            ->assertFormFieldExists('requirements')
            ->assertFormFieldExists('notes');
    }

    public function test_creating_a_payer_saves_its_details_and_requirements(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreatePayer::class)
            ->fillForm([
                'name' => 'Aetna Health',
                'type' => PayerType::Commercial->value,
                'portal_url' => 'https://portal.aetna.com',
                'contact_email' => 'credentialing@aetna.com',
                'contact_phone' => '(555) 123-4567',
                'requirements' => [
                    ['label' => 'W-9', 'required' => true],
                    ['label' => 'DEA Certificate', 'required' => false],
                ],
                'notes' => 'Use the provider portal for submissions.',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $payer = Payer::query()->where('name', 'Aetna Health')->firstOrFail();

        $this->assertSame(PayerType::Commercial, $payer->type);
        $this->assertSame('https://portal.aetna.com', $payer->portal_url);
        $this->assertSame('credentialing@aetna.com', $payer->contact_email);
        $this->assertSame('(555) 123-4567', $payer->contact_phone);
        $this->assertSame('Use the provider portal for submissions.', $payer->notes);
        $this->assertSame([
            ['label' => 'W-9', 'required' => true],
            ['label' => 'DEA Certificate', 'required' => false],
        ], $payer->requirements);
    }

    public function test_payer_name_and_type_are_required_and_the_name_is_unique(): void
    {
        $user = $this->createUserWithRole();

        Payer::factory()->create(['name' => 'Aetna Health']);

        $this->actingAs($user);

        Livewire::test(CreatePayer::class)
            ->fillForm([
                'name' => 'Aetna Health',
                'type' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'unique',
                'type' => 'required',
            ]);

        $this->assertSame(1, Payer::query()->where('name', 'Aetna Health')->count());
    }

    public function test_edit_page_shows_existing_payer_values(): void
    {
        $user = $this->createUserWithRole();

        $payer = Payer::factory()->create([
            'name' => 'Cigna',
            'type' => PayerType::Medicare,
            'portal_url' => 'https://portal.cigna.com',
            'contact_email' => 'network@cigna.com',
            'contact_phone' => '(555) 987-6543',
            'notes' => 'Escalate denials to the network team.',
            'requirements' => [
                ['label' => 'State License', 'required' => true],
            ],
        ]);

        $this->actingAs($user)
            ->get('/admin/payers/'.$payer->getKey().'/edit')
            ->assertOk()
            ->assertSee('Cigna')
            ->assertSee('Requirements checklist');

        Livewire::test(EditPayer::class, ['record' => $payer->getKey()])
            ->assertFormFieldExists('name')
            ->assertFormFieldExists('requirements')
            ->assertFormSet([
                'name' => 'Cigna',
                'type' => PayerType::Medicare,
                'portal_url' => 'https://portal.cigna.com',
                'contact_email' => 'network@cigna.com',
                'contact_phone' => '(555) 987-6543',
                'notes' => 'Escalate denials to the network team.',
            ]);
    }

    public function test_list_page_shows_enrolled_provider_names_and_the_count(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create([
            'first_name' => 'Zora',
            'middle_name' => null,
            'last_name' => 'Hale',
            'suffix' => null,
        ]);

        $payer = Payer::factory()->create(['name' => 'Aetna Health']);

        $enrollment = Enrollment::factory()
            ->for($provider)
            ->for($payer, 'payer')
            ->forStage(EnrollmentStage::Submitted)
            ->create();

        $this->actingAs($user)
            ->get('/admin/payers')
            ->assertOk()
            ->assertSee('Aetna Health')
            ->assertSee('Zora Hale')
            ->assertSee('1 enrollment');

        Livewire::test(ListPayers::class)
            ->assertCanSeeTableRecords([$payer])
            ->assertSee('Zora Hale');
    }

    public function test_edit_page_renders_the_payer_enrollments_relation_manager(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create([
            'first_name' => 'Zora',
            'middle_name' => null,
            'last_name' => 'Hale',
            'suffix' => null,
        ]);

        $payer = Payer::factory()->create();

        $enrollment = Enrollment::factory()
            ->for($provider)
            ->for($payer, 'payer')
            ->forStage(EnrollmentStage::Submitted)
            ->create(['tracking_number' => 'TRK-12345']);

        $this->actingAs($user);

        Livewire::test(EditPayer::class, ['record' => $payer->getKey()])
            ->assertSeeLivewire(EnrollmentsRelationManager::class);

        Livewire::test(EnrollmentsRelationManager::class, [
            'ownerRecord' => $payer,
            'pageClass' => EditPayer::class,
        ])
            ->assertOk()
            ->assertCanSeeTableRecords([$enrollment])
            ->assertSee('Zora Hale')
            ->assertSee('TRK-12345');
    }

    public function test_creating_an_enrollment_from_the_payer_relation_manager_assigns_the_payer(): void
    {
        $user = $this->createUserWithRole();

        $provider = Provider::factory()->create();
        $payer = Payer::factory()->create();

        $this->actingAs($user);

        Livewire::test(EnrollmentsRelationManager::class, [
            'ownerRecord' => $payer,
            'pageClass' => EditPayer::class,
        ])
            ->callAction(TestAction::make(CreateAction::class)->table(), [
                'provider_id' => $provider->id,
                'status' => EnrollmentStage::Submitted->value,
                'tracking_number' => 'TRK-55555',
                'submitted_at' => today()->toDateString(),
            ])
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('enrollments', [
            'payer_id' => $payer->id,
            'provider_id' => $provider->id,
            'status' => EnrollmentStage::Submitted->value,
            'tracking_number' => 'TRK-55555',
        ]);
    }
}
