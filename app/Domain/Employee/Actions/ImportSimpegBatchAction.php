<?php

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use App\Domain\Employee\Models\Rank;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\SimpegImportIssue;
use App\Domain\Employee\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ImportSimpegBatchAction
{
    private const FIELD_RULES = [
        'nip' => ['required', 'string', 'max:30'],
        'name' => ['nullable', 'string', 'max:200'],
        'employment_status' => ['nullable', 'string', 'max:50'],
        'team' => ['nullable', 'string', 'max:150'],
        'position' => ['nullable', 'string', 'max:150'],
        'rank' => ['nullable', 'string', 'max:100'],
        'grade' => ['nullable', 'string', 'max:100'],
        'rank_start_date' => ['nullable', 'date_format:Y-m-d'],
        'next_salary_review_date' => ['nullable', 'date_format:Y-m-d'],
        'retirement_date' => ['nullable', 'date_format:Y-m-d'],
    ];

    private const MASTER_FIELDS = [
        'team' => [Team::class, 'team_id'],
        'position' => [Position::class, 'position_id'],
        'rank' => [Rank::class, 'rank_id'],
        'grade' => [Grade::class, 'grade_id'],
    ];

    public function handle(string $batchId, array $records): SimpegImport
    {
        return DB::transaction(function () use ($batchId, $records): SimpegImport {
            $import = SimpegImport::query()->firstOrCreate(
                ['batch_id' => $batchId],
                [
                    'source' => 'playwright',
                    'status' => 'processing',
                    'total_records' => count($records),
                    'updated_records' => 0,
                    'issue_records' => 0,
                    'started_at' => now(),
                ],
            );

            if (! $import->wasRecentlyCreated) {
                return $import;
            }

            $updatedRecords = 0;
            $issueRecords = 0;

            foreach ($records as $record) {
                $issues = $this->validateRecord($record);

                if ($issues !== []) {
                    $this->storeIssues($import, $record, $issues);
                    $issueRecords++;

                    continue;
                }

                $nip = trim($record['nip']);
                $employee = Employee::query()->where('nip', $nip)->first();

                if (! $employee) {
                    $this->storeIssues($import, $record, [
                        'nip' => ['NIP tidak ditemukan pada data induk BAGASTA.'],
                    ]);
                    $issueRecords++;

                    continue;
                }

                $updates = $this->employeeUpdates($record, $issues);

                if ($issues !== []) {
                    $this->storeIssues($import, $record, $issues);
                    $issueRecords++;

                    continue;
                }

                if ($updates === []) {
                    $this->storeIssues($import, $record, [
                        'record' => ['Record tidak memuat field yang dapat diperbarui.'],
                    ]);
                    $issueRecords++;

                    continue;
                }

                $employee->fill($updates)->save();
                $updatedRecords++;
            }

            $import->forceFill([
                'status' => $issueRecords > 0 ? 'completed_with_issues' : 'completed',
                'updated_records' => $updatedRecords,
                'issue_records' => $issueRecords,
                'completed_at' => now(),
            ])->save();

            return $import->refresh();
        });
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function validateRecord(mixed $record): array
    {
        if (! is_array($record)) {
            return ['record' => ['Format record harus berupa objek.']];
        }

        $validator = Validator::make($record, self::FIELD_RULES);

        if ($validator->fails()) {
            return $validator->errors()->toArray();
        }

        return [];
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<string, array<int, string>>  $issues
     * @return array<string, mixed>
     */
    private function employeeUpdates(array $record, array &$issues): array
    {
        $updates = [];

        foreach (['name', 'employment_status', 'rank_start_date', 'next_salary_review_date', 'retirement_date'] as $field) {
            if ($this->hasValue($record, $field)) {
                $updates[$field] = trim((string) $record[$field]);
            }
        }

        foreach (self::MASTER_FIELDS as $field => [$model, $foreignKey]) {
            if (! $this->hasValue($record, $field)) {
                continue;
            }

            $master = $this->findMaster($model, trim((string) $record[$field]));

            if (! $master) {
                $issues[$field][] = 'Nilai tidak ditemukan secara unik pada master BAGASTA.';

                continue;
            }

            $updates[$foreignKey] = $master->getKey();
        }

        return $updates;
    }

    /**
     * Cocokkan kode lebih dulu, lalu nama yang harus unik.
     *
     * @param  class-string<Team|Position|Rank|Grade>  $model
     */
    private function findMaster(string $model, string $value): Team|Position|Rank|Grade|null
    {
        $byCode = $model::query()->where('code', $value)->limit(2)->get();

        if ($byCode->count() === 1) {
            return $byCode->first();
        }

        if ($byCode->count() > 1) {
            return null;
        }

        $byName = $model::query()->where('name', $value)->limit(2)->get();

        return $byName->count() === 1 ? $byName->first() : null;
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array<string, array<int, string>>  $issues
     */
    private function storeIssues(SimpegImport $import, mixed $record, array $issues): void
    {
        $nip = is_array($record) && isset($record['nip']) && is_scalar($record['nip'])
            ? mb_substr(trim((string) $record['nip']), 0, 30)
            : null;

        foreach ($issues as $field => $messages) {
            $value = is_array($record) && isset($record[$field]) && is_scalar($record[$field])
                ? trim((string) $record[$field])
                : null;

            SimpegImportIssue::create([
                'simpeg_import_id' => $import->id,
                'nip' => $nip,
                'field' => mb_substr($field, 0, 64),
                'reason' => implode(' ', $messages),
                'received_value' => in_array($field, array_keys(self::MASTER_FIELDS), true)
                    ? mb_substr((string) $value, 0, 255)
                    : null,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $record
     */
    private function hasValue(array $record, string $field): bool
    {
        return array_key_exists($field, $record)
            && $record[$field] !== null
            && is_scalar($record[$field])
            && trim((string) $record[$field]) !== '';
    }
}
