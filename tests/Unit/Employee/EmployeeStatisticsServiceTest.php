<?php

namespace Tests\Unit\Employee;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Services\EmployeeStatisticsService;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Tests\TestCase;

class EmployeeStatisticsServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function pegawai(array $attributes = [], ?string $gradeCode = null): Employee
    {
        $employee = new Employee(array_merge([
            'name' => 'Pegawai',
            'employment_status' => 'PNS',
            'is_active' => true,
        ], $attributes));

        $employee->setRelation('grade', $gradeCode !== null ? new Grade(['code' => $gradeCode]) : null);

        return $employee;
    }

    public function test_ringkasan_menghitung_kelompok_usia_masa_kerja_dan_golongan(): void
    {
        $today = Carbon::parse('2026-12-17');
        Carbon::setTestNow($today);

        $employees = new Collection([
            $this->pegawai([
                'gender' => 'L',
                'education' => 'S1',
                'employment_status' => 'PNS',
                'birth_date' => $today->copy()->subYears(25)->toDateString(),
                'cpns_start_date' => $today->copy()->subYears(2)->toDateString(),
                'retirement_date' => $today->copy()->addYears(2)->toDateString(),
            ], 'II/c'),
            $this->pegawai([
                'gender' => 'P',
                'education' => 'S1',
                'employment_status' => 'PNS',
                'birth_date' => $today->copy()->subYears(35)->toDateString(),
                'cpns_start_date' => $today->copy()->subYears(4)->toDateString(),
                'retirement_date' => $today->copy()->addYears(7)->toDateString(),
            ], 'IV/a'),
            $this->pegawai([
                'gender' => 'L',
                'education' => 'SMA',
                'employment_status' => 'PPPK',
                'birth_date' => $today->copy()->subYears(45)->toDateString(),
                'cpns_start_date' => $today->copy()->subYears(8)->toDateString(),
                'retirement_date' => $today->copy()->addYears(12)->toDateString(),
            ]),
            $this->pegawai([
                'gender' => null,
                'education' => null,
                'employment_status' => 'PPPK',
                'birth_date' => $today->copy()->subYears(55)->toDateString(),
                'cpns_start_date' => $today->copy()->subYears(15)->toDateString(),
                'retirement_date' => $today->copy()->addYears(17)->toDateString(),
            ]),
            $this->pegawai([
                'gender' => null,
                'education' => null,
                'employment_status' => 'PNS',
                'birth_date' => $today->copy()->subYears(60)->toDateString(),
                'cpns_start_date' => null,
                'retirement_date' => $today->copy()->subYears(1)->toDateString(),
            ]),
            $this->pegawai([
                'gender' => null,
                'education' => null,
                'employment_status' => 'PNS',
                'birth_date' => null,
                'cpns_start_date' => null,
                'retirement_date' => null,
            ]),
        ]);

        $stats = app(EmployeeStatisticsService::class)->summarize($employees, $today);

        $this->assertSame(6, $stats['total']);
        $this->assertSame(2, $stats['male']);
        $this->assertSame(1, $stats['female']);
        $this->assertSame(33, $stats['malePercentage']);
        $this->assertSame(17, $stats['femalePercentage']);
        $this->assertSame(['S1' => 2, 'SMA' => 1], $stats['education']->all());
        $this->assertSame(['PNS' => 4, 'PPPK' => 2], $stats['employmentStatus']->all());
        $this->assertSame(['II/c' => 1, 'IV/a' => 1, 'Belum diisi' => 4], $stats['gradeDistribution']->all());
        $this->assertSame([
            '2027-2031' => 1,
            '2032-2036' => 1,
            '2037-2041' => 1,
            '2042-2046' => 1,
        ], $stats['retirementProjection']->all());
        $this->assertSame([
            '<30' => 1,
            '30–39' => 1,
            '40–49' => 1,
            '50–57' => 1,
            '58+' => 1,
        ], $stats['ageGroups']->all());
        $this->assertSame([
            '<3' => 1,
            '3–5' => 1,
            '6–10' => 1,
            '>10' => 1,
        ], $stats['serviceGroups']->all());
    }

    public function test_ringkasan_menangani_koleksi_kosong(): void
    {
        $stats = app(EmployeeStatisticsService::class)->summarize(new Collection(), Carbon::parse('2026-12-17'));

        $this->assertSame(0, $stats['total']);
        $this->assertSame(0, $stats['malePercentage']);
        $this->assertSame(0, $stats['femalePercentage']);
        $this->assertSame([], $stats['education']->all());
        $this->assertSame([], $stats['employmentStatus']->all());
        $this->assertSame([], $stats['gradeDistribution']->all());
        $this->assertSame([], $stats['retirementProjection']->all());
        $this->assertSame(['<30' => 0, '30–39' => 0, '40–49' => 0, '50–57' => 0, '58+' => 0], $stats['ageGroups']->all());
        $this->assertSame(['<3' => 0, '3–5' => 0, '6–10' => 0, '>10' => 0], $stats['serviceGroups']->all());
    }
}
