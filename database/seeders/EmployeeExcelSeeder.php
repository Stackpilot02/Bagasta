<?php

namespace Database\Seeders;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use OpenSpout\Reader\XLSX\Reader;

class EmployeeExcelSeeder extends Seeder
{
    public function run(): void
    {
        $filePath = base_path('Daftar_Pegawai_2026.xlsx');

        if (! file_exists($filePath)) {
            $this->command->error("File {$filePath} tidak ditemukan.");

            return;
        }

        $reader = new Reader;
        $reader->open($filePath);

        $isHeader = true;

        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $cells = array_map(fn ($cell) => $cell->getValue(), $row->getCells());

                if ($isHeader) {
                    $isHeader = false;

                    continue;
                }

                $nipBps = trim((string) ($cells[0] ?? ''));
                $nip = trim((string) ($cells[1] ?? ''));
                $name = trim((string) ($cells[2] ?? ''));
                $genderRaw = trim((string) ($cells[3] ?? ''));
                $positionName = trim((string) ($cells[5] ?? ''));
                $tmtJab = $this->parseDate($cells[7] ?? null);
                $golCode = trim((string) ($cells[8] ?? ''));
                $tmtGol = $this->parseDate($cells[9] ?? null);
                $status = trim((string) ($cells[10] ?? ''));
                $education = trim((string) ($cells[11] ?? ''));
                $tmtCpns = $this->parseDate($cells[12] ?? null);
                $userEmail = trim((string) ($cells[13] ?? ''));

                if (empty($nip) || empty($name)) {
                    continue;
                }

                $gender = match (strtolower($genderRaw)) {
                    'l', 'laki - laki', 'laki-laki', 'pria' => 'L',
                    'p', 'perempuan', 'wanita' => 'P',
                    default => null,
                };

                $position = null;
                if ($positionName !== '') {
                    $position = Position::query()->firstOrCreate(
                        ['name' => $positionName],
                        ['is_active' => true]
                    );
                }

                $grade = null;
                if ($golCode !== '') {
                    $grade = Grade::query()->firstOrCreate(
                        ['code' => $golCode],
                        ['name' => "Golongan {$golCode}"]
                    );
                }

                $employee = Employee::query()->updateOrCreate(
                    ['nip' => $nip],
                    [
                        'old_nip' => $nipBps ?: null,
                        'name' => $name,
                        'position_id' => $position?->id,
                        'grade_id' => $grade?->id,
                        'rank_id' => null,
                        'email' => $userEmail ?: null,
                        'gender' => $gender,
                        'education' => $education ?: null,
                        'cpns_start_date' => $tmtCpns,
                        'rank_start_date' => $tmtGol,
                        'employment_status' => $status ?: 'PNS',
                        'is_active' => true,
                    ]
                );

                if (! empty($userEmail)) {
                    $username = strstr($userEmail, '@', true);
                    if (! $username) {
                        $username = $userEmail;
                    }

                    User::unguarded(function () use ($username, $name, $employee, $userEmail): void {
                        User::query()->updateOrCreate(
                            ['username' => $username],
                            [
                                'name' => $name,
                                'employee_id' => $employee->id,
                                'email' => $userEmail,
                                'password' => Hash::make('password'),
                                'is_active' => true,
                            ]
                        );
                    });
                }
            }
        }

        $reader->close();
    }

    private function parseDate(mixed $value): ?string
    {
        if (! $value) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        $valStr = trim((string) $value);
        if ($valStr === '') {
            return null;
        }

        try {
            return Carbon::createFromFormat('d-m-Y', $valStr)->format('Y-m-d');
        } catch (\Throwable) {
            try {
                return Carbon::parse($valStr)->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }
    }
}
