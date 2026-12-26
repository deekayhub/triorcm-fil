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
                'tracking_number' => 'TRK-12345',
                're_credentialing_date' => '2027-03-15',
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
            ->assertFormFieldExists('status')
            ->assertFormFieldExists('submitted_at')
            ->assertFormFieldExists('approved_at')
            ->assertFormFieldExists('effective_date')
            ->assertFormFieldExists('re_credentialing_date')
            ->assertFormFieldExists('notes')
            ->assertFormSet([
                'provider_id' => $provider->id,
                'payer_id' => $payer->id,
                'status' => EnrollmentStage::Submitted,
                'tracking_number' => 'TRK-12345',
                're_credentialing_date' => '2027-03-15',
                'notes' => 'Awaiting payer response.',
            ]);
    }

    public function test_editing_an_enrollment_saves_the_status_and_dates(): void
    {
        $user = $this->createUserWithRole();
        $enrollment = Enrollment::factory()->forStage(EnrollmentStage::Submitted)->create();

        $this->actingAs($user);

        Livewire::test(EditEnrollment::class, ['record' => $enrollment->getKey()])
            ->fillForm([
                'status' => EnrollmentStage::Approved->value,
                'approved_at' => today()->toDateString(),
                'effective_date' => today()->addDays(30)->toDateString(),
                're_credentialing_date' => today()->addDays(120)->toDateString(),
                'tracking_number' => 'TRK-99999',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $enrollment->refresh();

        $this->assertSame(EnrollmentStage::Approved, $enrollment->status);
        $this->assertSame(today()->toDateString(), $enrollment->approved_at->toDateString());
        $this->assertSame(today()->addDays(30)->toDateString(), $enrollment->effective_date->toDateString());
        $this->assertSame(today()->addDays(120)->toDateString(), $enrollment->re_credentialing_date->toDateString());
        $this->assertSame('TRK-99999', $enrollment->tracking_number);
    }

    public function test_enrollment_requires_a_provider_payer_and_status(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreateEnrollment::class)
            ->fillForm([
                'provider_id' => null,
                'payer_id' => null,
                'status' => null,
            ])
            ->call('create')
            ->assertHasFormErrors([
                'provider_id' => 'required',
                'payer_id' => 'required',
                'status' => 'required',
            ]);

        $this->assertSame(0, Enrollment::query()->count());
    }

    public function test_list_page_shows_the_provider_payer_and_status(): void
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
