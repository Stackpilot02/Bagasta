<?php

namespace App\Http\Controllers\Api;

use App\Domain\Employee\Actions\ImportSimpegBatchAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SimpegImportController extends Controller
{
    private const ALLOWED_FIELDS = [
        'nip',
        'name',
        'employment_status',
        'team',
        'position',
        'rank',
        'grade',
        'rank_start_date',
        'next_salary_review_date',
        'retirement_date',
    ];

    public function store(Request $request, ImportSimpegBatchAction $action): JsonResponse
    {
        $payload = $request->all();
        $allowedTopLevelFields = ['batch_id', 'records'];

        if (array_diff(array_keys($payload), $allowedTopLevelFields) !== []) {
            return response()->json([
                'message' => 'Payload memuat field yang tidak diizinkan.',
                'errors' => ['payload' => ['Hanya batch_id dan records yang diperbolehkan.']],
            ], JsonResponse::HTTP_UNPROCESSABLE_ENTITY);
        }

        $maxRecords = max(1, (int) config('services.simpeg.max_records', 500));
        $allowedRecordFields = implode(',', self::ALLOWED_FIELDS);

        $data = Validator::make($payload, [
            'batch_id' => ['required', 'uuid'],
            'records' => ['required', 'array', 'min:1', 'max:'.$maxRecords],
            'records.*' => ['required', 'array:'.$allowedRecordFields],
        ])->validate();

        $import = $action->handle($data['batch_id'], $data['records']);

        return response()->json([
            'import_id' => $import->id,
            'batch_id' => $import->batch_id,
            'status' => $import->status,
            'total' => $import->total_records,
            'updated' => $import->updated_records,
            'issues' => $import->issue_records,
        ]);
    }
}
