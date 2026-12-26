<?php

namespace Tests\Feature;

use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RoleResourceTest extends TestCase
{
    use RefreshDatabase;

private function createAdmin(): \App\Models\User
    {
        $user = \App\Models\User::factory()->create();
        $user->assignRole(Role::findOrCreate('Super Admin', 'web'));

        return $user;
    }

    public function test_roles_page_lists_seeded_roles(): void
    {
        $this->seed();

        $this->actingAs($this->createAdmin())
            ->get('/admin/roles')
            ->assertOk()
            ->assertSee('Super Admin')
            ->assertSee('Read-only');
    }

    public function test_creating_a_role_syncs_its_permissions(): void
    {
        $this->seed();

        $admin = $this->createAdmin();

        $this->actingAs($admin);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'Billing Manager',
                'permissions' => [
                    'providers.view_any',
                    'tasks.create',
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::query()->where('name', 'Billing Manager')->firstOrFail();

        $this->assertTrue($role->hasPermissionTo('providers.view_any'));
        $this->assertTrue($role->hasPermissionTo('tasks.create'));
        $this->assertFalse($role->hasPermissionTo('roles.delete'));
    }

    public function test_editing_a_role_replaces_its_permissions(): void
    {
        $this->seed();

        $admin = $this->createAdmin();

        $role = Role::findOrCreate('Credentialing Manager', 'web');
        $role->syncPermissions(['providers.view_any']);

        $this->actingAs($admin);

        Livewire::test(EditRole::class, ['record' => $role->getKey()])
            ->fillForm([
                'permissions' => ['tasks.update', 'reports.view_any'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $role->refresh();

        $this->assertTrue($role->hasPermissionTo('tasks.update'));
        $this->assertTrue($role->hasPermissionTo('reports.view_any'));
        $this->assertFalse($role->hasPermissionTo('providers.view_any'));
    }

    public function test_role_permissions_match_the_catalog(): void
    {
        $this->seed();

        $role = Role::findOrCreate('Credentialing Manager', 'web');

        foreach ($role->permissions->pluck('name') as $permission) {
            $this->assertContains($permission, Permissions::allNames(), "Unexpected permission [{$permission}].");
        }
    }

    public function test_only_administrators_can_manage_roles(): void
    {
        $this->seed();

        $viewer = User::factory()->create();
        $viewer->assignRole(Role::findOrCreate('Read-only', 'web'));

        $this->actingAs($viewer)->get('/admin/roles')->assertOk();
        $this->actingAs($viewer)->get('/admin/roles/create')->assertForbidden();

        Livewire::test(CreateRole::class)->assertForbidden();
    }

    public function test_super_admin_role_cannot_be_deleted(): void
    {
        $this->seed();

        $admin = $this->createAdmin();

        $superAdmin = Role::findOrCreate('Super Admin', 'web');

        $this->actingAs($admin);

        $this->assertFalse($admin->can('delete', $superAdmin));
    }
}
