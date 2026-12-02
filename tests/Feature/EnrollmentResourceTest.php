<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStage;
use App\Filament\Resources\Enrollments\Pages\CreateEnrollment;
use App\Filament\Resources\Enrollments\Pages\EditEnrollment;
use App\Filament\Resources\Enrollments\Pages\ListEnrollments;
use App\Models\Enrollment;
use App\Models\Payer;
use App\Models\Provider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class EnrollmentResourceTest extends TestCase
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

    public function test_edit_page_renders_the_enrollment_form_with_existing_values(): void
    {
        $user = $this->createUserWithRole();
        $specialist = User::factory()->create(['name' => 'Sam Specialist']);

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
            ->create([
                'assigned_user_id' => $specialist->id,
                'reference_no' => 'REF-12345',
                'notes' => 'Awaiting payer response.',
            ]);

        $this->actingAs($user)
            ->get('/admin/enrollments/'.$enrollment->getKey().'/edit')
            ->assertOk()
            ->assertSee('Enrollment details')
            ->assertSee('Key dates')
            ->assertSee('Zora Hale')
            ->assertSee('Aetna Health');

        Livewire::test(EditEnrollment::class, ['record' => $enrollment->getKey()])
            ->assertFormFieldExists('provider_id')
            ->assertFormFieldExists('payer_id')
            ->assertFormFieldExists('stage')
            ->assertFormFieldExists('assigned_user_id')
            ->assertFormFieldExists('reference_no')
            ->assertFormFieldExists('submitted_at')
            ->assertFormFieldExists('approved_at')
            ->assertFormFieldExists('effective_date')
            ->assertFormFieldExists('notes')
            ->assertFormSet([
                'provider_id' => $provider->id,
                'payer_id' => $payer->id,
                'stage' => EnrollmentStage::Submitted,
                'assigned_user_id' => $specialist->id,
                'reference_no' => 'REF-12345',
                'notes' => 'Awaiting payer response.',
            ]);
    }

    public function test_editing_an_enrollment_saves_the_stage_and_dates(): void
    {
        $user = $this->createUserWithRole();
        $enrollment = Enrollment::factory()->forStage(EnrollmentStage::Submitted)->create();

        $this->actingAs($user);

        Livewire::test(EditEnrollment::class, ['record' => $enrollment->getKey()])
            ->fillForm([
                'stage' => EnrollmentStage::Approved->value,
                'approved_at' => today()->toDateString(),
                'effective_date' => today()->addDays(30)->toDateString(),
                'reference_no' => 'REF-99999',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $enrollment->refresh();

        $this->assertSame(EnrollmentStage::Approved, $enrollment->stage);
        $this->assertSame(today()->toDateString(), $enrollment->approved_at->toDateString());
        $this->assertSame(today()->addDays(30)->toDateString(), $enrollment->effective_date->toDateString());
        $this->assertSame('REF-99999', $enrollment->reference_no);
    }

    public function test_enrollment_requires_a_provider_payer_and_stage(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreateEnrollment::class)
            ->fillForm([
                'provider_id' => null,
                'payer_id' => null,
                'stage' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'provider_id' => 'required',
                'payer_id' => 'required',
                'stage' => 'required',
            ]);

        $this->assertSame(0, Enrollment::query()->count());
    }

    public function test_list_page_shows_the_provider_payer_and_stage(): void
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
            ->get('/admin/enrollments')
            ->assertOk()
            ->assertSee('Zora Hale')
            ->assertSee('Aetna Health');

        Livewire::test(ListEnrollments::class)
            ->assertCanSeeTableRecords([$enrollment])
            ->assertSee('Submitted');
    }
}
