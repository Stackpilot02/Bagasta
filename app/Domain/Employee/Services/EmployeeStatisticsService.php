<?php

namespace App\Domain\Employee\Services;

use App\Domain\Employee\Models\Employee;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Menghitung ringkasan statistik kepegawaian dari daftar pegawai aktif.
 */
class EmployeeStatisticsService
{
    /**
     * @param  Collection<int, Employee>  $employees
     * @return array<string, mixed>
     */
    public function summarize(Collection $employees, Carbon $today): array
    {
        $total = $employees->count();
        $male = $employees->where('gender', 'L')->count();
        $female = $employees->where('gender', 'P')->count();

        $gradeDistribution = $employees
            ->countBy(fn (Employee $employee) => $employee->grade?->code ?? 'Belum diisi')
            ->sortKeysUsing(fn (string $a, string $b) => $this->compareGradeCodes($a, $b));

        $retirementProjection = $this->countByYearRanges(
            $employees->pluck('retirement_date')->filter()->map(fn ($date) => Carbon::parse($date)->year),
            $today->year,
        );
        $ageGroups = $this->countAges($employees, $today);
        $serviceGroups = $this->countServiceYears($employees, $today);

        return [
            'total' => $total,
            'male' => $male,
            'female' => $female,
            'malePercentage' => $total ? (int) round($male / $total * 100) : 0,
            'femalePercentage' => $total ? (int) round($female / $total * 100) : 0,
            'education' => $employees->filter->education->countBy('education')->sortDesc(),
            'employmentStatus' => $employees->countBy('employment_status')->sortDesc(),
            'gradeDistribution' => $gradeDistribution,
            'retirementProjection' => $retirementProjection,
            'ageGroups' => $ageGroups,
            'serviceGroups' => $serviceGroups,
        ];
    }

    /**
     * Membandingkan kode golongan ASN secara numerik agar jenjang terurut alami.
     */
    private function compareGradeCodes(string $a, string $b): int
    {
        $order = ['I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4];
        preg_match('/^(I{1,3}|IV)(?:\\/([a-e]))?$/i', $a, $matchA);
        preg_match('/^(I{1,3}|IV)(?:\\/([a-e]))?$/i', $b, $matchB);

        $rankA = $a === 'Belum diisi' ? 100 : (isset($matchA[1]) ? ($order[strtoupper($matchA[1])] ?? 99) : 99);
        $rankB = $b === 'Belum diisi' ? 100 : (isset($matchB[1]) ? ($order[strtoupper($matchB[1])] ?? 99) : 99);

        return ($rankA <=> $rankB)
            ?: (strtolower($matchA[2] ?? '') <=> strtolower($matchB[2] ?? ''))
            ?: (strnatcasecmp($a, $b));
    }

    /**
     * Menghitung jumlah per kelompok usia dan masa kerja dengan label tetap.
     *
     * @param  Collection<int, Employee>  $employees
     * @return Collection<string, int>
     */
    private function countAges(Collection $employees, Carbon $today): Collection
    {
        $groups = collect(['<30' => 0, '30–39' => 0, '40–49' => 0, '50–57' => 0, '58+' => 0]);

        foreach ($employees as $employee) {
            if (! $employee->birth_date) {
                continue;
            }

            $age = Carbon::parse($employee->birth_date)->diffInYears($today);
            $group = match (true) {
                $age < 30 => '<30',
                $age < 40 => '30–39',
                $age < 50 => '40–49',
                $age < 58 => '50–57',
                default => '58+',
            };
            $groups[$group] = $groups[$group] + 1;
        }

        return $groups;
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return Collection<string, int>
     */
    private function countServiceYears(Collection $employees, Carbon $today): Collection
    {
        $groups = collect(['<3' => 0, '3–5' => 0, '6–10' => 0, '>10' => 0]);

        foreach ($employees as $employee) {
            if (! $employee->cpns_start_date) {
                continue;
            }

            $years = Carbon::parse($employee->cpns_start_date)->diffInYears($today);
            $group = match (true) {
                $years < 3 => '<3',
                $years < 6 => '3–5',
                $years <= 10 => '6–10',
                default => '>10',
            };
            $groups[$group] = $groups[$group] + 1;
        }

        return $groups;
    }

    /**
     * @param  Collection<int, int>  $years
     * @return Collection<string, int>
     */
    private function countByYearRanges(Collection $years, int $currentYear): Collection
    {
        $ranges = collect();

        foreach ($years as $year) {
            if ($year <= $currentYear) {
                continue;
            }

            $start = $currentYear + (intdiv($year - $currentYear - 1, 5) * 5) + 1;
            $label = $start.'-'.($start + 4);
            $ranges[$label] = ($ranges[$label] ?? 0) + 1;
        }

        return $ranges->sortKeysUsing(fn (string $a, string $b) => (int) $a <=> (int) $b);
    }
}
