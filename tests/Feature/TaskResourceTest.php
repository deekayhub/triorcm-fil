<?php

namespace Tests\Feature;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\Resources\Tasks\Pages\CreateTask;
use App\Filament\Resources\Tasks\Pages\EditTask;
use App\Filament\Resources\Tasks\Pages\ListTasks;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class TaskResourceTest extends TestCase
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

    public function test_task_list_page_renders_records_and_status_labels(): void
    {
        $user = $this->createUserWithRole();

        $task = Task::factory()->create([
            'title' => 'Chase malpractice insurance renewal',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::Urgent,
        ]);

        $this->actingAs($user)
            ->get('/admin/tasks')
            ->assertOk()
            ->assertSee('Chase malpractice insurance renewal')
            ->assertSee('In Progress')
            ->assertSee('Urgent');

        Livewire::test(ListTasks::class)
            ->assertCanSeeTableRecords([$task]);
    }

    public function test_creating_a_task_persists_the_related_provider_and_assignee(): void
    {
        $user = $this->createUserWithRole();
        $specialist = User::factory()->create(['name' => 'Sam Specialist']);

        $provider = Provider::factory()->create([
            'first_name' => 'Zora',
            'middle_name' => null,
            'last_name' => 'Hale',
            'suffix' => null,
        ]);

        $this->actingAs($user);

        Livewire::test(CreateTask::class)
            ->fillForm([
                'title' => 'Verify state license expiration',
                'related_type' => $provider::class,
                'related_id' => $provider->id,
                'priority' => TaskPriority::High->value,
                'status' => TaskStatus::Open->value,
                'assigned_user_id' => $specialist->id,
                'due_at' => today()->addDays(7)->toDateString(),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $task = Task::query()->where('title', 'Verify state license expiration')->sole();

        $this->assertSame($provider::class, $task->related_type);
        $this->assertSame($provider->id, $task->related_id);
        $this->assertSame(TaskPriority::High, $task->priority);
        $this->assertSame(TaskStatus::Open, $task->status);
        $this->assertSame($specialist->id, $task->assigned_user_id);
        $this->assertSame(today()->addDays(7)->toDateString(), $task->due_at->toDateString());
    }

    public function test_editing_a_task_updates_the_status_and_due_date(): void
    {
        $user = $this->createUserWithRole();
        $task = Task::factory()->create([
            'status' => TaskStatus::Open,
            'due_at' => today()->addDays(3),
        ]);

        $this->actingAs($user);

        Livewire::test(EditTask::class, ['record' => $task->getKey()])
            ->fillForm([
                'status' => TaskStatus::Done->value,
                'due_at' => today()->addDays(10)->toDateString(),
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $task->refresh();

        $this->assertSame(TaskStatus::Done, $task->status);
        $this->assertSame(today()->addDays(10)->toDateString(), $task->due_at->toDateString());
    }

    public function test_task_requires_a_title(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user);

        Livewire::test(CreateTask::class)
            ->fillForm(['title' => null])
            ->call('create')
            ->assertHasFormErrors(['title' => 'required']);

        $this->assertSame(0, Task::query()->count());
    }

    public function test_read_only_users_cannot_create_tasks(): void
    {
        $user = $this->createUserWithRole('Read-only');

        $this->assertFalse($user->can('create', Task::class));

        $this->actingAs($user)
            ->get('/admin/tasks/create')
            ->assertForbidden();

        $this->assertSame(0, Task::query()->count());
    }
}
