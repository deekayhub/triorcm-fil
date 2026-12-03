<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStage;
use App\Enums\ReportType;
use App\Filament\Pages\Reports;
use App\Filament\Reports\ReportBuilder;
use App\Filament\Reports\ReportExporter;
use App\Filament\Reports\ReportFilters;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Enrollment;
use App\Models\Payer;
use App\Models\Practice;
use App\Models\Provider;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ReportsPageTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role = 'Super Admin'): User
    {
        $user = User::factory()->create();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_reports_page_renders_every_report_for_a_manager(): void
    {
        $user = $this->createUserWithRole();

        $this->actingAs($user)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Provider pipeline')
            ->assertSee('Enrollment pipeline')
            ->assertSee('Payer turnaround')
            ->assertSee('Approval rate')
            ->assertSee('Expiring documents')
            ->assertSee('Attestation compliance')
            ->assertSee('Specialist workload')
            ->assertSee('Export CSV')
            ->assertSee('Export Excel');
    }

    public function test_specialists_cannot_see_the_workload_report(): void
    {
        $user = $this->createUserWithRole('Specialist');

        $this->actingAs($user)
            ->get('/admin/reports')
            ->assertOk()
            ->assertSee('Provider pipeline')
            ->assertDontSee('Specialist workload');

        $component = Livewire::test(Reports::class)
            ->set('activeReport', ReportType::SpecialistWorkload->value);

        $this->assertSame(ReportType::ProviderPipeline, $component->instance()->activeReportType());
    }

    public function test_turnaround_report_calculates_average_days_per_payer(): void
    {
        $this->actingAs($this->createUserWithRole());

        $payer = Payer::factory()->create(['name' => 'Aetna']);
        $provider = Provider::factory()->create();

        Enrollment::factory()->for($provider)->for($payer)->create([
            'stage' => EnrollmentStage::Approved,
            'submitted_at' => '2026-01-01',
            'approved_at' => '2026-01-11',
        ]);

        Enrollment::factory()->for($provider)->for($payer)->create([
            'stage' => EnrollmentStage::Approved,
            'submitted_at' => '2026-02-01',
            'approved_at' => '2026-02-21',
        ]);

        $component = Livewire::test(Reports::class)
            ->set('period', 'all')
            ->set('activeReport', ReportType::PayerTurnaround->value);

        $rows = $component->instance()->report()['rows'];

        $this->assertSame('Aetna', $rows[0]['payer']);
        $this->assertSame('15.0 days', $rows[0]['avg_days']['label']);
    }

    public function test_approval_rate_report_uses_decided_enrollments(): void
    {
        $this->actingAs($this->createUserWithRole());

        $payer = Payer::factory()->create(['name' => 'Cigna']);
        $provider = Provider::factory()->create();

        Enrollment::factory()->for($provider)->for($payer)->count(2)->create([
            'stage' => EnrollmentStage::Approved,
        ]);

        Enrollment::factory()->for($provider)->for($payer)->create([
            'stage' => EnrollmentStage::Denied,
        ]);

        $component = Livewire::test(Reports::class)
            ->set('period', 'all')
            ->set('activeReport', ReportType::ApprovalRate->value);

        $rows = $component->instance()->report()['rows'];

        $this->assertSame('Cigna', $rows[0]['payer']);
        $this->assertSame('67%', $rows[0]['approval_rate']['label']);
    }

    public function test_expiring_documents_report_respects_the_selected_window(): void
    {
        $this->actingAs($this->createUserWithRole());

        $provider = Provider::factory()->create([
            'first_name' => 'Jordan',
            'last_name' => 'Expiry',
        ]);

        Document::factory()->for($provider)->create([
            'expires_at' => today()->addDays(45),
        ]);

        $component = Livewire::test(Reports::class)
            ->set('activeReport', ReportType::ExpiringDocuments->value)
            ->set('documentWindow', '30');

        $this->assertSame([], $component->instance()->report()['rows']);

        $component->set('documentWindow', '60');

        $rows = $component->instance()->report()['rows'];

        $this->assertSame($provider->refresh()->full_name, $rows[0]['provider']);
        $this->assertSame('Expiring', $rows[0]['status']['label']);
    }

    public function test_payer_filter_limits_enrollment_reports(): void
    {
        $this->actingAs($this->createUserWithRole());

        $aetna = Payer::factory()->create(['name' => 'Aetna']);
        $cigna = Payer::factory()->create(['name' => 'Cigna']);
        $provider = Provider::factory()->create();

        Enrollment::factory()->for($provider)->for($aetna)->create([
            'stage' => EnrollmentStage::Approved,
        ]);

        Enrollment::factory()->for($provider)->for($cigna)->create([
            'stage' => EnrollmentStage::Approved,
        ]);

        $component = Livewire::test(Reports::class)
            ->set('period', 'all')
            ->set('activeReport', ReportType::ApprovalRate->value)
            ->set('payerId', (string) $aetna->id);

        $this->assertSame(
            ['Aetna'],
            array_column($component->instance()->report()['rows'], 'payer'),
        );
    }

    public function test_csv_export_contains_columns_and_rows(): void
    {
        $payer = Payer::factory()->create(['name' => 'UnitedHealthcare']);
        $provider = Provider::factory()->create();

        Enrollment::factory()->for($provider)->for($payer)->create([
            'stage' => EnrollmentStage::Approved,
            'submitted_at' => '2026-01-01',
            'approved_at' => '2026-01-08',
        ]);

        $report = app(ReportBuilder::class)->build(
            ReportType::PayerTurnaround,
            new ReportFilters(period: 'all'),
        );

        $csv = ReportExporter::toCsv($report);

        $this->assertStringContainsString('Payer,Approved,Average,Fastest,Slowest', $csv);
        $this->assertStringContainsString('UnitedHealthcare,1,"7.0 days"', $csv);
    }

    public function test_every_report_type_builds_with_activity(): void
    {
        $specialist = $this->createUserWithRole('Specialist');
        $practice = Practice::factory()->create();
        $payer = Payer::factory()->create();
        $provider = Provider::factory()->create([
            'practice_id' => $practice->id,
            'assigned_user_id' => $specialist->id,
        ]);

        Enrollment::factory()->for($provider)->for($payer)->create([
            'stage' => EnrollmentStage::Approved,
            'assigned_user_id' => $specialist->id,
            'submitted_at' => today()->subDays(10),
            'approved_at' => today()->subDays(5),
        ]);

        Document::factory()->for($provider)->expiring()->create();
        Attestation::factory()->for($provider)->create(['due_at' => today()->addDays(10)]);
        Task::factory()->create(['assigned_user_id' => $specialist->id]);

        $builder = app(ReportBuilder::class);
        $filters = new ReportFilters(period: 'all');

        foreach (ReportType::cases() as $type) {
            $report = $builder->build($type, $filters);

            $this->assertSame($type, $report['type']);
            $this->assertNotEmpty($report['title']);
            $this->assertNotEmpty($report['columns']);
            $this->assertIsArray($report['rows']);
            $this->assertIsArray($report['summary']);
        }
    }

    public function test_xlsx_export_produces_a_spreadsheet_file(): void
    {
        $payer = Payer::factory()->create(['name' => 'Humana']);
        $provider = Provider::factory()->create();

        Enrollment::factory()->for($provider)->for($payer)->create([
            'stage' => EnrollmentStage::Approved,
            'submitted_at' => '2026-01-01',
            'approved_at' => '2026-01-04',
        ]);

        $report = app(ReportBuilder::class)->build(
            ReportType::PayerTurnaround,
            new ReportFilters(period: 'all'),
        );

        $response = ReportExporter::xlsxDownload($report);

        ob_start();
        $response->sendContent();
        $xlsx = (string) ob_get_clean();

        $this->assertStringStartsWith('PK', $xlsx);
        $this->assertSame(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            $response->headers->get('Content-Type'),
        );
        $this->assertStringContainsString('.xlsx', (string) $response->headers->get('Content-Disposition'));
    }

    public function test_practice_filter_is_available_and_applied(): void
    {
        $this->actingAs($this->createUserWithRole());

        $practice = Practice::factory()->create(['name' => 'Northside Clinic']);
        $otherPractice = Practice::factory()->create(['name' => 'Southside Clinic']);

        Provider::factory()->count(2)->create([
            'practice_id' => $practice->id,
        ]);

        Provider::factory()->create([
            'practice_id' => $otherPractice->id,
        ]);

        $component = Livewire::test(Reports::class)
            ->set('practiceId', (string) $practice->id);

        $this->assertSame(
            ['Northside Clinic'],
            array_column($component->instance()->report()['rows'], 'practice'),
        );
    }
}
