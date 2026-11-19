<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceEntry;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Shared\Models\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class SavePerformanceEntryAction
{
    /**
     * @param  array{
     *     id?: int|null,
     *     year: int,
     *     quarter: int,
     *     team_leader_id: int,
     *     team_id?: int|null,
     *     strategic_target_id: int,
     *     performance_indicator_id: int,
     *     activity_text: string,
     *     obstacle_text?: string|null,
     *     solution_text?: string|null,
     *     follow_up_plan?: string|null,
     *     follow_up_deadline?: string|null,
     *     sort_order?: int
     * }  $data
     * @param  array<int>  $picIds
     * @param  array<UploadedFile>  $evidenceFiles
     */
    public function execute(array $data, array $picIds = [], array $evidenceFiles = [], ?int $userId = null): PerformanceEntry
    {
        $strategicTargetId = (int) $data['strategic_target_id'];
        $indicatorId = (int) $data['performance_indicator_id'];

        $indicator = PerformanceIndicator::where('id', $indicatorId)
            ->where('strategic_target_id', $strategicTargetId)
            ->first();

        if (! $indicator) {
            throw new InvalidArgumentException(
                'Indikator Kinerja Utama (IKU) tidak valid atau tidak berelasi dengan Sasaran Strategis yang dipilih.'
            );
        }

        $validPicIds = [];
        if (! empty($picIds)) {
            $validPicIds = Employee::query()
                ->whereIn('id', $picIds)
                ->where('is_active', true)
                ->pluck('id')
                ->toArray();
        }

        $teamLeader = Employee::find($data['team_leader_id']);
        $teamId = $data['team_id'] ?? $teamLeader?->team_id;

        return DB::transaction(function () use ($data, $indicator, $validPicIds, $evidenceFiles, $teamId, $userId) {
            $period = PerformancePeriod::firstOrCreate(
                [
                    'year' => (int) $data['year'],
                    'quarter' => (int) $data['quarter'],
                    'team_leader_id' => (int) $data['team_leader_id'],
                ],
                [
                    'team_id' => $teamId,
                ]
            );

            $entryId = $data['id'] ?? null;
            $entry = PerformanceEntry::find($entryId) ?? new PerformanceEntry;

            $entry->performance_period_id = $period->id;
            $entry->strategic_target_id = (int) $data['strategic_target_id'];
            $entry->performance_indicator_id = $indicator->id;
            $entry->activity_text = $data['activity_text'];
            $entry->obstacle_text = $data['obstacle_text'] ?? null;
            $entry->solution_text = $data['solution_text'] ?? null;
            $entry->follow_up_plan = $data['follow_up_plan'] ?? null;
            $entry->follow_up_deadline = ! empty($data['follow_up_deadline']) ? $data['follow_up_deadline'] : null;
            $entry->sort_order = (int) ($data['sort_order'] ?? 0);
            $entry->save();

            $entry->pics()->sync($validPicIds);

            if (! empty($evidenceFiles)) {
                $sort = (int) $entry->evidences()->max('sort_order') + 1;
                foreach ($evidenceFiles as $file) {
                    $storagePath = $file->store('performance-evidence', 'local');

                    $fileModel = File::create([
                        'uuid' => (string) Str::uuid(),
                        'original_name' => $file->getClientOriginalName(),
                        'storage_disk' => 'local',
                        'storage_path' => $storagePath,
                        'mime_type' => $file->getMimeType() ?? 'application/octet-stream',
                        'extension' => strtolower($file->getClientOriginalExtension()),
                        'size_bytes' => $file->getSize() ?? 0,
                        'uploaded_by' => $userId ?? auth()->user()?->getKey(),
                    ]);

                    $entry->evidences()->create([
                        'file_id' => $fileModel->id,
                        'title' => $file->getClientOriginalName(),
                        'sort_order' => $sort++,
                    ]);
                }
            }

            return $entry->fresh(['period.teamLeader', 'strategicTarget', 'indicator', 'pics', 'evidences.file']);
        });
    }
}
