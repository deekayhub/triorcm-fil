<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CommandPaletteTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Super Admin', 'web'));

        return $user;
    }

    public function test_header_renders_command_palette_trigger(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('fi-command-palette-trigger', false)
            ->assertSee('Open command palette');
    }

    public function test_command_palette_lists_navigation_and_create_commands(): void
    {
        $user = $this->createUserWithRole();

        $html = $this->actingAs($user)->get('/admin')->assertOk()->getContent();

        $this->assertStringContainsString('Create provider', $html);
        $this->assertStringContainsString('Create payer', $html);
        $this->assertStringContainsString('admin/providers', $html);
    }
}
