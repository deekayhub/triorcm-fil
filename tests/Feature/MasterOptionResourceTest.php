<?php

namespace Tests\Feature;

use App\Enums\MasterOptionGroup;
use App\Filament\Resources\Documents\Pages\CreateDocument;
use App\Filament\Resources\MasterOptions\Pages\CreateMasterOption;
use App\Filament\Resources\MasterOptions\Pages\EditMasterOption;
use App\Filament\Resources\MasterOptions\Pages\ListMasterOptions;
use App\Filament\Resources\Providers\Pages\CreateProvider;
use App\Filament\Resources\Providers\Pages\ViewProvider;
use App\Models\MasterOption;
use App\Models\Practice;
use App\Models\Provider;
use App\Models\ProviderLicense;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class MasterOptionResourceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a panel user that passes the role-based master option policies.
     */
    private function createUserWithRole(string $role = 'Super Admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_master_options_page_lists_seeded_option_groups(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user)
            ->get('/admin/master-options')
            ->assertOk()
            ->assertSee('Master Options')
            ->assertSee('License & ID Types')
            ->assertSee('Document Types')
            ->assertSee('Specialties')
            ->assertSee('Payer Types')
            ->assertSee('Practice Types')
            ->assertSee('Report Types')
            ->assertSee('Task Priorities');

        Livewire::test(ListMasterOptions::class)
            ->filterTable('group', MasterOptionGroup::LicenseType->value)
            ->assertCanSeeTableRecords([
                MasterOption::query()->where('value', 'state_license')->firstOrFail(),
            ]);

        Livewire::test(ListMasterOptions::class)
            ->filterTable('group', MasterOptionGroup::Specialty->value)
            ->assertCanSeeTableRecords([
                MasterOption::query()->where('value', 'Family Medicine')->firstOrFail(),
            ]);
    }

    public function test_creating_an_option_makes_it_selectable_in_provider_and_document_forms(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreateMasterOption::class)
            ->fillForm([
                'group' => MasterOptionGroup::LicenseType->value,
                'name' => 'Custom ID',
                'value' => 'custom_id',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('master_options', [
            'group' => MasterOptionGroup::LicenseType->value,
            'name' => 'Custom ID',
            'value' => 'custom_id',
        ]);

        $this->assertArrayHasKey('custom_id', MasterOption::optionsFor(MasterOptionGroup::LicenseType));

        Livewire::test(CreateProvider::class)->assertSee('Custom ID');

        Livewire::test(CreateMasterOption::class)
            ->fillForm([
                'group' => MasterOptionGroup::DocumentType->value,
                'name' => 'Custom Document',
                'value' => 'custom_document',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        Livewire::test(CreateDocument::class)->assertSee('Custom Document');
    }

    public function test_creating_a_specialty_makes_it_selectable_on_the_provider_form(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreateMasterOption::class)
            ->fillForm([
                'group' => MasterOptionGroup::Specialty->value,
                'name' => 'Pain Medicine',
                'value' => 'Pain Medicine',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $practice = Practice::factory()->create();

        Livewire::test(CreateProvider::class)
            ->fillForm([
                'first_name' => 'Grace',
                'last_name' => 'Hopper',
                'date_of_birth' => '1980-04-01',
                'ssn_last4' => '4321',
                'npi' => '1111111111',
                'primary_email' => 'grace@example.com',
                'phone' => '555-0100',
                'status' => 'active',
                'practice_id' => $practice->id,
                'licenses' => [],
                'locations' => [],
                'workHistory' => [],
                'specialties' => [
                    ['specialty' => 'Pain Medicine', 'is_primary' => true, 'taxonomy_code' => null, 'board_certified' => false],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('provider_specialties', ['specialty' => 'Pain Medicine']);
    }

    public function test_option_labels_and_values_are_unique_within_a_group(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreateMasterOption::class)
            ->fillForm([
                'group' => MasterOptionGroup::LicenseType->value,
                'name' => 'State License',
                'value' => 'state_license',
            ])
            ->call('create')
            ->assertHasFormErrors([
                'name' => 'unique',
                'value' => 'unique',
            ]);
    }

    public function test_editing_an_option_can_deactivate_it_without_losing_existing_labels(): void
    {
        $user = $this->createUserWithRole();
        $option = MasterOption::factory()->group(MasterOptionGroup::LicenseType)->create([
            'name' => 'Custom DEA',
            'value' => 'custom_dea',
            'is_active' => true,
        ]);

        $provider = Provider::factory()->create();
        ProviderLicense::factory()->create([
            'provider_id' => $provider->id,
            'type' => 'custom_dea',
            'number' => 'CD-123456',
        ]);

        $this->actingAs($user);

        Livewire::test(EditMasterOption::class, ['record' => $option->getKey()])
            ->fillForm([
                'name' => 'Custom DEA (Legacy)',
                'value' => 'custom_dea',
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertArrayNotHasKey('custom_dea', MasterOption::optionsFor(MasterOptionGroup::LicenseType));
        $this->assertSame('Custom DEA (Legacy)', MasterOption::labelFor(MasterOptionGroup::LicenseType, 'custom_dea'));

        Livewire::test(ViewProvider::class, ['record' => $provider->getKey()])
            ->assertSee('Custom DEA (Legacy)');
    }

    public function test_deleting_an_option_removes_it_from_the_master_list(): void
    {
        $user = $this->createUserWithRole();
        $option = MasterOption::factory()->group(MasterOptionGroup::WorkHistoryType)->create([
            'name' => 'Internship',
            'value' => 'internship',
        ]);

        $this->actingAs($user);

        Livewire::test(ListMasterOptions::class)
            ->callTableAction('delete', $option);

        $this->assertDatabaseMissing('master_options', ['id' => $option->getKey()]);
    }

    public function test_read_only_users_cannot_manage_master_options(): void
    {
        $user = $this->createUserWithRole('Read-only');

        $this->actingAs($user)
            ->get('/admin/master-options')
            ->assertOk();

        $this->actingAs($user)->get('/admin/master-options/create')->assertForbidden();

        Livewire::test(CreateMasterOption::class)->assertForbidden();
    }
}
