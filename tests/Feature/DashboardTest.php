<?php

namespace Tests\Feature;

use App\Enums\DocumentStatus;
use App\Enums\EnrollmentStage;
use App\Enums\LoginEventStatus;
use App\Enums\ProviderStatus;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\Resources\Documents\DocumentResource;
use App\Filament\Resources\Tasks\TaskResource;
use App\Filament\Widgets\DashboardStats;
use App\Filament\Widgets\DocumentStatusChart;
use App\Filament\Widgets\EnrollmentPipelineChart;
use App\Filament\Widgets\EnrollmentTrendChart;
use App\Filament\Widgets\ExpiringDocuments;
use App\Filament\Widgets\LoginChart;
use App\Filament\Widgets\PriorityTasks;
use App\Filament\Widgets\ProviderStatusChart;
use App\Filament\Widgets\TaskWorkloadChart;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Enrollment;
use App\Models\LoginEvent;
use App\Models\Payer;
use App\Models\Practice;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Create a panel user that passes the role-based policies.
     */
    private function createUserWithRole(): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate('Super Admin', 'web'));

        return $user;
    }

    public function test_dashboard_renders_credentialing_widgets(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Credentialing at a glance')
            ->assertSee('Sign-in activity')
            ->assertSee('Enrollment pipeline')
            ->assertSee('Enrollment volume')
            ->assertSee('Document compliance')
            ->assertSee('Open task workload')
            ->assertSee('Provider mix')
            ->assertSee('Documents requiring attention')
            ->assertSee('Tasks needing attention');
    }

    public function test_stats_show_live_credentialing_counts(): void
    {
        $this->travelTo('2026-12-02 09:00:00');

        $user = $this->createUserWithRole();
        $practice = Practice::factory()->create();
        $payers = Payer::factory()->count(3)->create();
        $payer = $payers->first();

        $activeProviders = Provider::factory()
            ->count(2)
            ->create([
                'status' => ProviderStatus::Active,
                'assigned_user_id' => $user->id,
                'practice_id' => $practice->id,
            ]);
        $pendingProvider = Provider::factory()->create([
            'status' => ProviderStatus::Pending,
            'assigned_user_id' => $user->id,
            'practice_id' => $practice->id,
        ]);

        Enrollment::factory()->for($activeProviders->first())->for($payer)->create(['stage' => EnrollmentStage::Intake]);
        Enrollment::factory()->for($activeProviders->last())->for($payer)->create(['stage' => EnrollmentStage::Intake]);
        Enrollment::factory()->for($pendingProvider)->for($payer)->create(['stage' => EnrollmentStage::Submitted]);
        Enrollment::factory()->for($activeProviders->first())->for($payer)->create(['stage' => EnrollmentStage::Approved]);

        Document::factory()->for($activeProviders->first())->expiring()->count(2)->create();
        Document::factory()->for($activeProviders->first())->expired()->create();
        Document::factory()->for($activeProviders->first())->missing()->create();
        Document::factory()->for($activeProviders->first())->valid()->create();

        Attestation::factory()->for($activeProviders->first())->create(['due_at' => today()->addDays(10)]);
        Attestation::factory()->for($activeProviders->last())->count(2)->create(['due_at' => today()->subDays(5)]);
        Attestation::factory()->for($activeProviders->last())->create(['due_at' => today()->addDays(90)]);

        Task::factory()->create([
            'status' => TaskStatus::Open,
            'priority' => TaskPriority::Urgent,
            'assigned_user_id' => $user->id,
        ]);
        Task::factory()->create([
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::High,
            'assigned_user_id' => $user->id,
        ]);
        Task::factory()->create([
            'status' => TaskStatus::Done,
            'priority' => TaskPriority::Urgent,
            'assigned_user_id' => $user->id,
        ]);

        LoginEvent::factory()->count(3)->create([
            'status' => LoginEventStatus::Success,
            'created_at' => now()->subDay(),
        ]);
        LoginEvent::factory()->create([
            'status' => LoginEventStatus::Failed,
            'created_at' => now()->subDay(),
        ]);

        Livewire::test(DashboardStats::class)
            ->assertSeeHtmlInOrder(['Active providers', '2', '1 pending onboarding'])
            ->assertSeeHtmlInOrder(['In-flight enrollments', '3', '1 submitted to payers'])
            ->assertSeeHtmlInOrder(['Approved enrollments', '1', '25% approval rate'])
            ->assertSeeHtmlInOrder(['Documents needing attention', '4', '1 expired · 1 missing'])
            ->assertSeeHtmlInOrder(['Attestations due', '3', '2 overdue'])
            ->assertSeeHtmlInOrder(['Open tasks', '2', '1 urgent'])
            ->assertSeeHtmlInOrder(['Successful sign-ins', '3', '1 failed attempt'])
            ->assertSeeHtmlInOrder(['Payer network', '3', '1 practice']);
    }

    public function test_login_chart_uses_real_events_and_respects_the_period_filter(): void
    {
        $this->travelTo('2026-12-02 09:00:00');

        LoginEvent::factory()->count(3)->create([
            'status' => LoginEventStatus::Success,
            'created_at' => now()->subDay(),
        ]);
        LoginEvent::factory()->create([
            'status' => LoginEventStatus::Failed,
            'created_at' => now()->subDay(),
        ]);
        LoginEvent::factory()->create([
            'status' => LoginEventStatus::Success,
            'created_at' => now()->subDays(10),
        ]);
        LoginEvent::factory()->create([
            'status' => LoginEventStatus::Failed,
            'created_at' => now()->subDays(15),
        ]);

        Livewire::test(LoginChart::class)
            ->assertSee('Successful sign-ins: 3. Failed sign-ins: 1.')
            ->set('filter', '30d')
            ->assertSee('Successful sign-ins: 4. Failed sign-ins: 2.');
    }

    public function test_enrollment_pipeline_chart_shows_stage_totals(): void
    {
        $provider = Provider::factory()->create();
        $payer = Payer::factory()->create();

        Enrollment::factory()->for($provider)->for($payer)->count(2)->create(['stage' => EnrollmentStage::Intake]);
        Enrollment::factory()->for($provider)->for($payer)->create(['stage' => EnrollmentStage::Submitted]);
        Enrollment::factory()->for($provider)->for($payer)->create(['stage' => EnrollmentStage::Approved]);

        Livewire::test(EnrollmentPipelineChart::class)
            ->assertSee('Enrollments by stage. Intake: 2, Verification: 0, Submitted: 1, Approved: 1, Denied: 0.');
    }

    public function test_priority_tasks_widget_lists_only_open_work_in_due_date_order(): void
    {
        $this->travelTo('2026-12-02 09:00:00');

        $urgentTask = Task::factory()->create([
            'title' => 'Resolve urgent credentialing issue',
            'status' => TaskStatus::Open,
            'priority' => TaskPriority::Urgent,
            'due_at' => today(),
        ]);
        $openTask = Task::factory()->create([
            'title' => 'Follow up on missing document',
            'status' => TaskStatus::InProgress,
            'priority' => TaskPriority::High,
            'due_at' => today()->addDay(),
        ]);
        $doneTask = Task::factory()->create([
            'title' => 'Completed task',
            'status' => TaskStatus::Done,
            'priority' => TaskPriority::Urgent,
            'due_at' => today(),
        ]);

        Livewire::test(PriorityTasks::class)
            ->assertCanSeeTableRecords([$urgentTask, $openTask], inOrder: true)
            ->assertCanNotSeeTableRecords([$doneTask]);
    }

    public function test_enrollment_trend_chart_groups_new_enrollments_by_month(): void
    {
        $this->travelTo('2026-12-02 09:00:00');

        $provider = Provider::factory()->create();
        $payer = Payer::factory()->create();

        Enrollment::factory()->for($provider)->for($payer)->create(['created_at' => '2026-09-15 10:00:00']);
        Enrollment::factory()->for($provider)->for($payer)->count(2)->create(['created_at' => now()]);

        Livewire::test(EnrollmentTrendChart::class)
            ->assertSee('New enrollments by month. Jul 2026: 0, Aug 2026: 0, Sep 2026: 1, Oct 2026: 0, Nov 2026: 0, Dec 2026: 2.');
    }

    public function test_document_status_chart_shows_every_status_total(): void
    {
        $provider = Provider::factory()->create();

        Document::factory()->for($provider)->expiring()->count(2)->create();
        Document::factory()->for($provider)->expired()->create();
        Document::factory()->for($provider)->missing()->create();
        Document::factory()->for($provider)->valid()->create();
        Document::factory()->for($provider)->create([
            'status' => DocumentStatus::UnderReview,
            'expires_at' => null,
        ]);

        Livewire::test(DocumentStatusChart::class)
            ->assertSee('Documents by status. Valid: 1, Expiring: 2, Expired: 1, Missing: 1, Under Review: 1.');
    }

    public function test_task_workload_chart_only_counts_open_work(): void
    {
        Task::factory()->create(['status' => TaskStatus::Open, 'priority' => TaskPriority::Urgent]);
        Task::factory()->count(2)->create(['status' => TaskStatus::InProgress, 'priority' => TaskPriority::High]);
        Task::factory()->create(['status' => TaskStatus::Done, 'priority' => TaskPriority::Urgent]);

        Livewire::test(TaskWorkloadChart::class)
            ->assertSee('Open tasks by priority. Low: 0, Medium: 0, High: 2, Urgent: 1.');
    }

    public function test_provider_status_chart_shows_provider_mix(): void
    {
        Provider::factory()->count(2)->create(['status' => ProviderStatus::Active]);
        Provider::factory()->create(['status' => ProviderStatus::Pending]);
        Provider::factory()->create(['status' => ProviderStatus::Inactive]);

        Livewire::test(ProviderStatusChart::class)
            ->assertSee('Providers by status. Active: 2, Pending: 1, Inactive: 1.');
    }

    public function test_expiring_documents_widget_only_lists_documents_needing_attention(): void
    {
        $provider = Provider::factory()->create();

        $expiring = Document::factory()->for($provider)->expiring()->create();
        $expired = Document::factory()->for($provider)->expired()->create();
        $missing = Document::factory()->for($provider)->missing()->create();
        $valid = Document::factory()->for($provider)->valid()->create();

        Livewire::test(ExpiringDocuments::class)
            ->assertCanSeeTableRecords([$expiring, $expired, $missing])
            ->assertCanNotSeeTableRecords([$valid]);
    }

    public function test_dashboard_tables_are_capped_at_ten_with_links_to_full_pages(): void
    {
        $this->travelTo('2026-12-02 09:00:00');

        $provider = Provider::factory()->create();

        $documents = collect(range(1, 12))
            ->map(fn (int $day): Document => Document::factory()
                ->for($provider)
                ->create(['expires_at' => today()->addDays($day)]));

        $tasks = collect(range(1, 12))
            ->map(fn (int $day): Task => Task::factory()->create([
                'status' => TaskStatus::Open,
                'due_at' => today()->addDays($day),
            ]));

        Livewire::test(ExpiringDocuments::class)
            ->assertSee('View all documents')
            ->assertSee(DocumentResource::getUrl('index'))
            ->assertCanSeeTableRecords($documents->take(10))
            ->assertCanNotSeeTableRecords($documents->slice(10));

        Livewire::test(PriorityTasks::class)
            ->assertSee('View all tasks')
            ->assertSee(TaskResource::getUrl('index'))
            ->assertCanSeeTableRecords($tasks->take(10))
            ->assertCanNotSeeTableRecords($tasks->slice(10));
    }
}
