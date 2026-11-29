<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Rank;
use App\Livewire\Portal\Employee\EmployeeDirectory;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EmployeeAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
    }

    public function test_statistics_menghasilkan_agregasi_golongan_pensiun_usia_dan_masa_kerja(): void
    {
        $today = now()->startOfDay();
        $admin = User::factory()->create(['username' => 'admin_kepegawaian']);
        $admin->assignRole('Admin Kepegawaian');

        $gradeII = Grade::create(['code' => 'II/c', 'name' => 'Golongan II/c']);
        $gradeIV = Grade::create(['code' => 'IV/a', 'name' => 'Golongan IV/a']);
        $rankII = Rank::create(['code' => 'II/c', 'name' => 'Pengatur']);
        $rankIV = Rank::create(['code' => 'IV/a', 'name' => 'Pembina']);

        $employee = static function (array $data): Employee {
            static $index = 0;
            $index++;

            return Employee::create(array_merge([
                'nip' => sprintf('199001010000%06d', $index),
                'name' => 'Pegawai '.$index,
                'employment_status' => 'PNS',
                'is_active' => true,
            ], $data));
        };

        $employee([
            'grade_id' => $gradeII->id,
            'rank_id' => $rankII->id,
            'birth_date' => $today->copy()->subYears(25)->toDateString(),
            'cpns_start_date' => $today->copy()->subYears(2)->toDateString(),
            'retirement_date' => $today->copy()->addYears(2)->toDateString(),
        ]);
        $employee([
            'grade_id' => $gradeIV->id,
            'rank_id' => $rankIV->id,
            'birth_date' => $today->copy()->subYears(35)->toDateString(),
            'cpns_start_date' => $today->copy()->subYears(4)->toDateString(),
            'retirement_date' => $today->copy()->addYears(7)->toDateString(),
        ]);
        $employee([
            'birth_date' => $today->copy()->subYears(45)->toDateString(),
            'cpns_start_date' => $today->copy()->subYears(8)->toDateString(),
            'retirement_date' => $today->copy()->addYears(12)->toDateString(),
        ]);
        $employee([
            'birth_date' => $today->copy()->subYears(55)->toDateString(),
            'cpns_start_date' => $today->copy()->subYears(15)->toDateString(),
            'retirement_date' => $today->copy()->addYears(17)->toDateString(),
        ]);
        $employee([
            'birth_date' => $today->copy()->subYears(60)->toDateString(),
            'cpns_start_date' => null,
            'retirement_date' => $today->copy()->subYears(1)->toDateString(),
        ]);
        $employee([
            'birth_date' => null,
            'cpns_start_date' => null,
            'retirement_date' => null,
        ]);
        $employee([
            'is_active' => false,
            'grade_id' => $gradeII->id,
            'birth_date' => $today->copy()->subYears(28)->toDateString(),
            'cpns_start_date' => $today->copy()->subYears(1)->toDateString(),
            'retirement_date' => $today->copy()->addYears(4)->toDateString(),
        ]);

        $stats = Livewire::actingAs($admin)
            ->test(EmployeeDirectory::class)
            ->instance()
            ->statistics;

        $this->assertSame(['II/c' => 1, 'IV/a' => 1, 'Belum diisi' => 4], $stats['gradeDistribution']->all());
        $this->assertSame([
            $today->year + 1 .'-'.($today->year + 5) => 1,
            $today->year + 6 .'-'.($today->year + 10) => 1,
            $today->year + 11 .'-'.($today->year + 15) => 1,
            $today->year + 16 .'-'.($today->year + 20) => 1,
        ], $stats['retirementProjection']->all());
        $this->assertSame(['<30' => 1, '30–39' => 1, '40–49' => 1, '50–57' => 1, '58+' => 1], $stats['ageGroups']->all());
        $this->assertSame(['<3' => 1, '3–5' => 1, '6–10' => 1, '>10' => 1], $stats['serviceGroups']->all());
    }

    public function test_statistics_menangani_grade_tidak_dikenal_tanpa_gagal(): void
    {
        $admin = User::factory()->create(['username' => 'admin_kepegawaian']);
        $admin->assignRole('Admin Kepegawaian');
        $grade = Grade::create(['code' => 'IX', 'name' => 'Golongan IX']);
        Rank::create(['code' => 'IX', 'name' => 'Golongan IX']);

        Employee::create([
            'nip' => '1990010100000001',
            'name' => 'Pegawai PPPK',
            'employment_status' => 'PPPK',
            'is_active' => true,
            'grade_id' => $grade->id,
        ]);

        $stats = Livewire::actingAs($admin)
            ->test(EmployeeDirectory::class)
            ->instance()
            ->statistics;

        Employee::create([
            'nip' => '1990010100000002',
            'name' => 'Pegawai Tanpa Golongan',
            'employment_status' => 'PNS',
            'is_active' => true,
        ]);

        $stats = Livewire::actingAs($admin)
            ->test(EmployeeDirectory::class)
            ->instance()
            ->statistics;

        $this->assertSame(['IX' => 1, 'Belum diisi' => 1], $stats['gradeDistribution']->all());
    }
}
