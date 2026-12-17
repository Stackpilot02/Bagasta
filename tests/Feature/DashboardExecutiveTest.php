<?php

namespace Tests\Feature;

use App\Domain\Agenda\Models\AgendaEvent;
use App\Domain\Announcement\Models\Announcement;
use App\Domain\Employee\Models\Employee;
use App\Domain\Finance\Actions\ImportFaDetailAction;
use App\Domain\Finance\Models\BudgetFaImport;
use App\Domain\Finance\Models\BudgetYear;
use App\Domain\Monitoring\Models\MonitoringItem;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\Support\FaExcelFixture;
use Tests\TestCase;

class DashboardExecutiveTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_executive_metrics_and_budget_summary(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        Employee::create([
            'nip' => '199001012020011001',
            'name' => 'Budi',
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertViewHas('metrics', fn ($m) => $m['employees_active'] === 1)
            ->assertViewHas('budgetSummary', fn ($b) => $b['current_ceiling'] === 0.0)
            ->assertSee('Dashboard Eksekutif')
            ->assertSee('bps-tricolor-bar')
            ->assertSee('bg-bps-blue-600')
            ->assertSee('bg-bps-green-600')
            ->assertSee('bg-bps-orange-500')
            ->assertSeeInOrder(['Komposisi Pegawai Aktif', 'Agenda Hari Ini', 'Pengumuman Terbaru', 'Akses Cepat 7 Modul Prioritas'])
            ->assertSee('lg:col-span-3')
            ->assertSee('xl:grid-cols-7');
    }

    public function test_dashboard_menempatkan_ringkasan_anggaran_di_hero(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        BudgetYear::updateOrCreate(
            ['year' => (int) now()->format('Y')],
            ['initial_ceiling' => 500000000]
        );

        MonitoringItem::create([
            'name' => 'SKP Bulanan', 'slug' => 'skp-bulanan',
            'type' => MonitoringItem::TYPE_DOCUMENT, 'period_type' => MonitoringItem::PERIOD_MONTHLY,
            'target_value' => 1, 'is_active' => true, 'sort_order' => 10,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSeeInOrder(['Pagu & Realisasi', 'Monitoring Kepatuhan']);
    }

    public function test_dashboard_shows_greeting_name_of_employee(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        $employee = Employee::create([
            'nip' => '199001012020011002',
            'name' => 'Budi Santoso',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);
        $user->employee_id = $employee->id;
        $user->save();

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Budi Santoso');
    }

    public function test_dashboard_lists_today_agenda_and_announcements(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        AgendaEvent::create([
            'title' => 'Rapat Hari Ini',
            'starts_at' => now(),
            'category' => 'Rapat',
            'created_by' => $user->id,
        ]);
        Announcement::create([
            'title' => 'Pengumuman Baru',
            'body' => 'Isi pengumuman',
            'priority' => 'normal',
            'publish_at' => now(),
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertSee('Rapat Hari Ini')
            ->assertSee('Pengumuman Baru');
    }

    public function test_dashboard_eksekutif_memakai_total_snapshot(): void
    {
        $this->seed(RbacSeeder::class);
        Storage::fake('local');
        $user = User::where('username', 'superadmin')->firstOrFail();
        $this->actingAs($user);

        BudgetYear::updateOrCreate(
            ['year' => (int) now()->format('Y')],
            ['initial_ceiling' => 100000000]
        );
        $import = app(ImportFaDetailAction::class)->handle(FaExcelFixture::make());
        $import->update(['status' => BudgetFaImport::STATUS_PUBLISHED, 'published_at' => now()]);

        $this->get('/')
            ->assertOk()
            ->assertViewHas('budgetSummary', fn ($summary) => $summary['current_ceiling'] === 14424032000.0
                && $summary['total_realizations'] === 13814074236.0);
    }

    public function test_dashboard_shows_employee_composition(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        Employee::create(['nip' => '199001012020011001', 'name' => 'PNS One', 'employment_status' => 'PNS', 'is_active' => true]);
        Employee::create(['nip' => '199001012020011002', 'name' => 'PNS Two', 'employment_status' => 'PNS', 'is_active' => true]);
        Employee::create(['nip' => '199001012020011003', 'name' => 'PPPK One', 'employment_status' => 'PPPK', 'is_active' => true]);

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertViewHas('employeeComposition', fn ($c) => $c['PNS'] === 2 && $c['PPPK'] === 1);
    }

    public function test_dashboard_arsip_digital_menghitung_berkas_yang_tampil_di_menu_arsip(): void
    {
        $this->seed(RbacSeeder::class);
        $user = User::where('username', 'superadmin')->firstOrFail();

        $this->file('bmn', 'internal');
        $this->file('kepegawaian', 'restricted');
        // Berkas transaksi keuangan tidak tampil di Semua Berkas.
        $this->file('keuangan', 'internal');

        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertViewHas('metrics', fn ($m) => $m['archives_total'] === 2);
    }

    public function test_dashboard_arsip_digital_mengikuti_visibilitas_pengguna(): void
    {
        $this->seed(RbacSeeder::class);

        $employee = User::factory()->create(['username' => 'pegawai-dashboard']);
        $employee->assignRole('Pegawai');

        $this->file('bmn', 'internal');
        $this->file('kepegawaian', 'restricted');

        $this->actingAs($employee)->get('/')
            ->assertOk()
            ->assertViewHas('metrics', fn ($m) => $m['archives_total'] === 1);
    }

    private function file(string $module, string $visibility): void
    {
        File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => $module.'-berkas.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'uji/'.$module.'-berkas.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 10,
            'uploaded_by' => User::factory()->create(['username' => 'unggah-'.Str::lower(Str::random(8))])->id,
            'source_module' => $module,
            'source_label' => ucfirst($module),
            'visibility' => $visibility,
        ]);
    }
}
