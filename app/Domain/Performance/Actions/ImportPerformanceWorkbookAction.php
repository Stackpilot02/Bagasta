<?php

namespace App\Domain\Performance\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Performance\Models\PerformanceIndicator;
use App\Domain\Performance\Models\PerformanceOutput;
use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Models\PerformancePeriod;
use App\Domain\Performance\Models\PerformancePeriodOutput;
use App\Domain\Performance\Models\StrategicTarget;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use App\Domain\Performance\Support\PerformanceWorkbookReader;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

/**
 * Mengimpor lembar kerja Monitoring Kinerja Triwulanan ke struktur RO.
 *
 * Satu RO dapat memiliki banyak isian, tetapi impor ini menyatukan isian
 * sejenis dari satu RO menjadi satu baris agar mudah diedit melalui aplikasi.
 */
class ImportPerformanceWorkbookAction
{
    private const COLUMN_TYPES = [
        'D' => PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP,
        'E' => PerformanceOutputEntry::TYPE_ACTIVITY,
        'F' => PerformanceOutputEntry::TYPE_OBSTACLE,
        'G' => PerformanceOutputEntry::TYPE_SOLUTION,
        'H' => PerformanceOutputEntry::TYPE_FOLLOW_UP,
    ];

    private const MONTHS = [
        'januari' => 1,
        'februari' => 2,
        'maret' => 3,
        'april' => 4,
        'mei' => 5,
        'juni' => 6,
        'juli' => 7,
        'agustus' => 8,
        'september' => 9,
        'oktober' => 10,
        'november' => 11,
        'desember' => 12,
    ];

    public function __construct(private readonly PerformanceWorkbookReader $reader) {}

    /**
     * @param  array<int, int>  $quarters
     * @return array<string, mixed>
     */
    public function execute(
        string $path,
        int $year,
        array $quarters,
        int $teamLeaderId,
        bool $dryRun = false,
        bool $force = false,
    ): array {
        $quarters = array_values(array_unique(array_map('intval', $quarters)));
        sort($quarters);

        if ($quarters === []) {
            throw new InvalidArgumentException('Pilih minimal satu triwulan yang akan diimpor.');
        }

        foreach ($quarters as $quarter) {
            if ($quarter < 1 || $quarter > 4) {
                throw new InvalidArgumentException('Triwulan harus berada di antara 1 dan 4.');
            }
        }

        $leader = Employee::query()->whereKey($teamLeaderId)->first();

        if (! $leader) {
            throw new InvalidArgumentException('Ketua Tim tidak ditemukan.');
        }

        $employees = Employee::query()->where('is_active', true)->orderBy('name')->get();
        $employeesByName = $this->employeeMap($employees);

        $plan = [
            'targets' => [],
            'indicators' => [],
            'outputs' => [],
            'period_outputs' => [],
            'entries' => [],
            'warnings' => [],
            'pics' => [],
        ];

        $perQuarter = [];

        foreach ($quarters as $quarter) {
            $sheetName = 'TW '.$this->roman($quarter).' '.$year;

            if (! array_key_exists($sheetName, $this->reader->sheetNames($path))) {
                throw new InvalidArgumentException("Sheet \"{$sheetName}\" tidak ditemukan pada berkas Excel.");
            }

            $rows = $this->reader->rows($path, $sheetName);
            $quarterPlan = $this->parseQuarter($rows, $year, $quarter, $employees, $employeesByName);

            $this->mergePlan($plan, $quarterPlan);
            $this->mergeOutputsByName($plan);

            $perQuarter[$quarter] = [
                'sheet' => $sheetName,
                'outputs' => count(array_filter(array_keys($quarterPlan['period_outputs']), fn ($key) => str_starts_with($key, $quarter.'|'))),
                'entries' => $this->countEntries($quarterPlan['entries']),
                'warnings' => count($quarterPlan['warnings']),
            ];
        }

        $summary = $this->summarize($plan, $perQuarter, $year, $leader->id);

        if (! $dryRun) {
            $this->persist($plan, $year, $leader, $force, $summary);
        }

        return $summary;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @param  Collection<int, Employee>  $employees
     * @param  array<string, Employee>  $employeesByName
     * @return array<string, mixed>
     */
    private function parseQuarter(array $rows, int $year, int $quarter, $employees, array $employeesByName): array
    {
        $plan = [
            'targets' => [],
            'indicators' => [],
            'outputs' => [],
            'period_outputs' => [],
            'entries' => [],
            'warnings' => [],
            'pics' => [],
        ];

        $blocks = $this->blocks($rows);
        $targetSort = [];
        $indicatorSort = [];
        $outputSort = [];

        foreach ($blocks as $block) {
            $ikuCode = $block['iku_code'];
            $ikuName = $block['iku_name'];
            $targetName = $block['target_name'];
            $targetCode = $this->strategicTargetCode($ikuCode);

            if (! isset($plan['targets'][$targetCode])) {
                $targetSort[$targetCode] = count($targetSort) + 1;
                $plan['targets'][$targetCode] = [
                    'code' => $targetCode,
                    'name' => $targetName,
                    'sort_order' => $targetSort[$targetCode],
                ];
            }

            if (! isset($plan['indicators'][$ikuCode])) {
                $indicatorSort[$ikuCode] = count($indicatorSort) + 1;
                $plan['indicators'][$ikuCode] = [
                    'target_code' => $targetCode,
                    'code' => $ikuCode,
                    'name' => $ikuName,
                    'sort_order' => $indicatorSort[$ikuCode],
                ];
            }

            $picName = $this->firstNonEmpty(array_map(fn ($row) => trim($row['I'] ?? ''), $block['rows']));
            $deadlineValue = $this->firstNonEmpty(array_map(fn ($row) => trim($row['J'] ?? ''), $block['rows']));
            $deadline = $this->parseDate($deadlineValue);

            if ($deadlineValue !== '' && $deadline === null) {
                $plan['warnings'][] = "Batas waktu \"{$deadlineValue}\" pada IKU {$ikuCode} tidak dikenali.";
            }

            $pic = $this->matchEmployee($picName, $employees, $employeesByName);

            if ($picName !== '' && $pic === null) {
                $plan['warnings'][] = "PIC \"{$picName}\" pada IKU {$ikuCode} tidak cocok dengan data pegawai.";
            }

            $synthetic = $this->syntheticOutput($block);
            $syntheticName = $synthetic['name'] ?? null;

            $currentRo = array_fill_keys(array_keys(self::COLUMN_TYPES), null);
            $pendingName = array_fill_keys(array_keys(self::COLUMN_TYPES), null);
            $lastCode = null;

            if ($synthetic !== null) {
                $lastCode = $synthetic['code'];

                foreach ($currentRo as $column => $code) {
                    $currentRo[$column] = $synthetic['code'];
                }

                $this->ensureOutput($plan, $outputSort, $ikuCode, $synthetic['code'], $synthetic['name']);
                $this->ensurePeriodOutput($plan, $quarter, $ikuCode, $synthetic['code'], $picName, $pic, $deadline);
            }

            foreach ($block['rows'] as $rowNumber => $row) {
                // Sebagian sel tidak memuat header RO, padahal header RO ada
                // pada kolom lain di baris yang sama. Gunakan sebagai cadangan.
                $rowHeaderCode = $this->rowHeaderCode($row);

                foreach (self::COLUMN_TYPES as $column => $type) {
                    $value = $row[$column] ?? '';

                    if (trim($value) === '') {
                        continue;
                    }

                    $lines = preg_split('/\r\n|\r|\n/', $value);
                    $buffer = [];

                    $flush = function () use (&$buffer, &$currentRo, &$lastCode, $column, $type, $rowNumber, $rowHeaderCode, $quarter, $ikuCode, $picName, $pic, $deadline, $syntheticName, &$plan, &$outputSort): void {
                        $content = $this->normalizeContent(implode("\n", $buffer));
                        $buffer = [];

                        if ($syntheticName !== null && $content !== '') {
                            $lines = explode("\n", $content);

                            if (mb_strtolower(trim($lines[0])) === mb_strtolower($syntheticName)) {
                                array_shift($lines);
                                $content = trim(implode("\n", $lines));
                            }
                        }

                        if ($content === '' || preg_match('/^[-\s]+$/u', $content)) {
                            return;
                        }

                        // Utamakan header pada baris yang sama agar isian tidak
                        // menempel pada RO lama ketika sel hanya memuat header
                        // di kolom lain (mis. kolom aktivitas).
                        $code = $currentRo[$column] ?? $rowHeaderCode ?? $lastCode;

                        if ($code === null) {
                            $plan['warnings'][] = "Baris {$rowNumber} kolom {$column} tidak memiliki RO dan dilewati.";

                            return;
                        }

                        $this->ensureOutput($plan, $outputSort, $ikuCode, $code, '');
                        $this->ensurePeriodOutput($plan, $quarter, $ikuCode, $code, $picName, $pic, $deadline);

                        $key = $quarter.'|'.$ikuCode.'|'.$code;
                        $plan['entries'][$key][$type][] = $content;
                    };

                    foreach ($lines as $line) {
                        $trimmed = trim($line);
                        $header = $this->header($trimmed);

                        if ($header !== null) {
                            ($flush)();

                            $code = $this->resolveOutputCode(
                                $plan,
                                $ikuCode,
                                $header['code'],
                                $header['name'],
                            );

                            $currentRo[$column] = $code;
                            $lastCode = $code;
                            $pendingName[$column] = $header['name'] === '' ? $code : null;

                            $this->ensureOutput($plan, $outputSort, $ikuCode, $code, $header['name']);

                            if ($header['name'] !== '') {
                                $this->ensurePeriodOutput($plan, $quarter, $ikuCode, $code, $picName, $pic, $deadline);
                            }

                            continue;
                        }

                        if ($trimmed === '') {
                            continue;
                        }

                        // Baris kode kegiatan non-RO (mis. "2902.FAN.ZZ1")
                        // bukan isian, jadi tidak disimpan sebagai konten.
                        if ($this->isCodeLabelLine($trimmed)) {
                            continue;
                        }

                        if ($pendingName[$column] !== null) {
                            $code = $this->resolveOutputCode(
                                $plan,
                                $ikuCode,
                                $pendingName[$column],
                                $trimmed,
                            );

                            $this->ensureOutput($plan, $outputSort, $ikuCode, $code, $trimmed);
                            $this->ensurePeriodOutput($plan, $quarter, $ikuCode, $code, $picName, $pic, $deadline);

                            $currentRo[$column] = $code;
                            $lastCode = $code;
                            $pendingName[$column] = null;

                            continue;
                        }

                        $buffer[] = $trimmed;
                    }

                    ($flush)();
                }
            }

            if ($pic !== null) {
                $plan['pics'][$pic->id] = true;
            }
        }

        return $plan;
    }

    /**
     * @param  array<int, array<string, string>>  $rows
     * @return array<int, array<string, mixed>>
     */
    private function blocks(array $rows): array
    {
        $blocks = [];
        $current = null;

        foreach ($rows as $rowNumber => $row) {
            $ikuCode = trim($row['A'] ?? '');
            $targetName = trim($row['B'] ?? '');
            $ikuName = trim($row['C'] ?? '');

            if ($rowNumber >= 10 && preg_match('/^\d+(\.\d+)+$/', $ikuCode) && $targetName !== '' && $ikuName !== '') {
                if ($current !== null) {
                    $blocks[] = $current;
                }

                $current = [
                    'iku_code' => $ikuCode,
                    'iku_name' => $ikuName,
                    'target_name' => $targetName,
                    'rows' => [],
                ];
            }

            if ($current !== null) {
                $current['rows'][$rowNumber] = $row;
            }
        }

        if ($current !== null) {
            $blocks[] = $current;
        }

        return $blocks;
    }

    /**
     * Blok IKU tanpa kode RO (mis. dukungan manajemen) tetap dibuatkan satu RO.
     *
     * @param  array<string, mixed>  $block
     * @return array{code: string, name: string}|null
     */
    private function syntheticOutput(array $block): ?array
    {
        foreach ($block['rows'] as $row) {
            foreach (array_keys(self::COLUMN_TYPES) as $column) {
                foreach (preg_split('/\r\n|\r|\n/', $row[$column] ?? '') as $line) {
                    if ($this->header(trim($line)) !== null) {
                        return null;
                    }
                }
            }
        }

        $name = '';

        foreach ($block['rows'] as $row) {
            foreach (array_keys(self::COLUMN_TYPES) as $column) {
                foreach (preg_split('/\r\n|\r|\n/', $row[$column] ?? '') as $line) {
                    if (trim($line) !== '') {
                        $name = trim($line);
                        break 3;
                    }
                }
            }
        }

        if ($name === '') {
            $name = $block['iku_name'];
        }

        return [
            'code' => $block['iku_code'].'-RO',
            'name' => $name,
        ];
    }

    /**
     * @return array{code: string, name: string}|null
     */
    private function header(string $line): ?array
    {
        $line = trim($line);

        if ($line === '' || mb_strlen($line) > 300) {
            return null;
        }

        $codePattern = '(\d{4})\s*[.\s]\s*(BMA|UBB|QDB|CAN)\s*[.\s]\s*(\d{3})(?![A-Z0-9])';

        // Header dengan penanda RO/Rincian Output.
        $withMarker = '/^(?i:rincian\s*ou(?:tput|put)?|ro)\s*[:.\-]?\s*'
            .$codePattern.'\s*[.:\-]*\s*(.*)$/u';

        if (preg_match($withMarker, $line, $matches)) {
            return [
                'code' => $this->formatOutputCode($matches),
                'name' => trim($matches[4]),
            ];
        }

        // Sebagian sel menulis kode RO tanpa penanda (mis. "2903 BMA 005.
        // Dokumen ...") dan tetap harus dibaca sebagai header, bukan isian.
        $withoutMarker = '/^'.$codePattern.'\s*[.:\-]*\s*(.+)$/u';

        if (preg_match($withoutMarker, $line, $matches)) {
            return [
                'code' => $this->formatOutputCode($matches),
                'name' => trim($matches[4]),
            ];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $matches
     */
    private function formatOutputCode(array $matches): string
    {
        return strtoupper(trim($matches[1].' '.$matches[2].' '.$matches[3]));
    }

    /**
     * Kode kegiatan non-RO seperti "2902.FAN.ZZ1" bukan isian.
     */
    private function isCodeLabelLine(string $line): bool
    {
        return (bool) preg_match('/^\d{4}\s*[.\s]\s*[A-Z]{2,4}\s*[.\s]\s*[A-Z0-9]{2,4}\b/u', $line);
    }

    /**
     * @param  array<string, string>  $row
     */
    private function rowHeaderCode(array $row): ?string
    {
        foreach (array_keys(self::COLUMN_TYPES) as $column) {
            foreach (preg_split('/\r\n|\r|\n/', $row[$column] ?? '') as $line) {
                $header = $this->header(trim($line));

                if ($header !== null) {
                    return $header['code'];
                }
            }
        }

        return null;
    }

    /**
     * Kode RO yang berbeda tipis tetapi bernama sama pada IKU yang sama
     * dianggap satu RO (mis. 2909/8130 BMA 005).
     *
     * @param  array<string, mixed>  $plan
     */
    private function resolveOutputCode(array $plan, string $ikuCode, string $code, string $name): string
    {
        if (isset($plan['outputs'][$ikuCode.'|'.$code])) {
            return $code;
        }

        if ($name === '') {
            return $code;
        }

        $nameKey = $this->normalizeName($name);

        foreach ($plan['outputs'] as $output) {
            if ($output['iku_code'] === $ikuCode && $this->normalizeName($output['name']) === $nameKey) {
                return $output['code'];
            }
        }

        return $code;
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<string, int>  $outputSort
     */
    private function ensureOutput(array &$plan, array &$outputSort, string $ikuCode, string $code, string $name): void
    {
        $key = $ikuCode.'|'.$code;

        if (! isset($plan['outputs'][$key])) {
            $outputSort[$ikuCode] = ($outputSort[$ikuCode] ?? 0) + 1;

            $plan['outputs'][$key] = [
                'iku_code' => $ikuCode,
                'code' => $code,
                'name' => $name,
                'sort_order' => $outputSort[$ikuCode],
            ];

            return;
        }

        if ($plan['outputs'][$key]['name'] === '' && $name !== '') {
            $plan['outputs'][$key]['name'] = $name;
        }
    }

    /**
     * @param  array<string, mixed>  $plan
     */
    private function ensurePeriodOutput(array &$plan, int $quarter, string $ikuCode, string $code, string $picName, ?Employee $pic, ?string $deadline): void
    {
        $key = $quarter.'|'.$ikuCode.'|'.$code;

        if (isset($plan['period_outputs'][$key])) {
            if ($plan['period_outputs'][$key]['pic_id'] === null && $pic !== null) {
                $plan['period_outputs'][$key]['pic_id'] = $pic->id;
                $plan['period_outputs'][$key]['pic_name'] = $picName;
            }

            if ($plan['period_outputs'][$key]['follow_up_deadline'] === null && $deadline !== null) {
                $plan['period_outputs'][$key]['follow_up_deadline'] = $deadline;
            }

            return;
        }

        $plan['period_outputs'][$key] = [
            'quarter' => $quarter,
            'iku_code' => $ikuCode,
            'code' => $code,
            'pic_name' => $picName,
            'pic_id' => $pic?->id,
            'follow_up_deadline' => $deadline,
        ];
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<string, mixed>  $quarterPlan
     */
    private function mergePlan(array &$plan, array $quarterPlan): void
    {
        foreach ($quarterPlan['targets'] as $key => $value) {
            if (! isset($plan['targets'][$key])) {
                $plan['targets'][$key] = $value;
            }
        }

        foreach ($quarterPlan['indicators'] as $key => $value) {
            if (! isset($plan['indicators'][$key])) {
                $plan['indicators'][$key] = $value;
            }
        }

        foreach ($quarterPlan['outputs'] as $key => $value) {
            if (! isset($plan['outputs'][$key])) {
                $plan['outputs'][$key] = $value;
            } elseif ($plan['outputs'][$key]['name'] === '' && $value['name'] !== '') {
                $plan['outputs'][$key]['name'] = $value['name'];
            }
        }

        $plan['period_outputs'] += $quarterPlan['period_outputs'];
        $plan['entries'] += $quarterPlan['entries'];
        $plan['warnings'] = array_merge($plan['warnings'], $quarterPlan['warnings']);
        $plan['pics'] += $quarterPlan['pics'];
    }

    /**
     * Menggabungkan RO berbeda kode tetapi bernama sama pada IKU yang sama,
     * supaya satu RO tidak tercatat ganda antar triwulan.
     *
     * @param  array<string, mixed>  $plan
     */
    private function mergeOutputsByName(array &$plan): void
    {
        $groups = [];

        foreach ($plan['outputs'] as $key => $output) {
            if (trim($output['name']) === '') {
                continue;
            }

            $nameKey = $output['iku_code'].'|'.$this->normalizeName($output['name']);
            $groups[$nameKey][] = $key;
        }

        foreach ($groups as $keys) {
            if (count($keys) < 2) {
                continue;
            }

            $canonicalKey = array_shift($keys);
            $canonical = $plan['outputs'][$canonicalKey];
            $canonicalCode = $canonical['code'];
            $ikuCode = $canonical['iku_code'];

            foreach ($keys as $key) {
                $removedCode = $plan['outputs'][$key]['code'];

                $this->moveEntriesToCode($plan, $ikuCode, $removedCode, $canonicalCode);
                $this->movePeriodOutputToCode($plan, $ikuCode, $removedCode, $canonicalCode);

                unset($plan['outputs'][$key]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $plan
     */
    private function moveEntriesToCode(array &$plan, string $ikuCode, string $fromCode, string $toCode): void
    {
        foreach (array_keys($plan['entries']) as $key) {
            [$quarter, $entryIku, $code] = explode('|', (string) $key, 3);

            if ($entryIku !== $ikuCode || $code !== $fromCode) {
                continue;
            }

            $targetKey = $quarter.'|'.$ikuCode.'|'.$toCode;

            foreach ($plan['entries'][$key] as $type => $contents) {
                $plan['entries'][$targetKey][$type] = array_merge(
                    $plan['entries'][$targetKey][$type] ?? [],
                    $contents,
                );
            }

            unset($plan['entries'][$key]);
        }
    }

    /**
     * @param  array<string, mixed>  $plan
     */
    private function movePeriodOutputToCode(array &$plan, string $ikuCode, string $fromCode, string $toCode): void
    {
        foreach (array_keys($plan['period_outputs']) as $key) {
            [$quarter, $periodIku, $code] = explode('|', (string) $key, 3);

            if ($periodIku !== $ikuCode || $code !== $fromCode) {
                continue;
            }

            $source = $plan['period_outputs'][$key];
            $targetKey = $quarter.'|'.$ikuCode.'|'.$toCode;

            if (! isset($plan['period_outputs'][$targetKey])) {
                $source['code'] = $toCode;
                $plan['period_outputs'][$targetKey] = $source;
            } else {
                if ($plan['period_outputs'][$targetKey]['pic_id'] === null && $source['pic_id'] !== null) {
                    $plan['period_outputs'][$targetKey]['pic_id'] = $source['pic_id'];
                    $plan['period_outputs'][$targetKey]['pic_name'] = $source['pic_name'];
                }

                if ($plan['period_outputs'][$targetKey]['follow_up_deadline'] === null && $source['follow_up_deadline'] !== null) {
                    $plan['period_outputs'][$targetKey]['follow_up_deadline'] = $source['follow_up_deadline'];
                }
            }

            unset($plan['period_outputs'][$key]);
        }
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<int, array<string, mixed>>  $perQuarter
     * @return array<string, mixed>
     */
    private function summarize(array $plan, array $perQuarter, int $year, int $teamLeaderId): array
    {
        $entryCounts = [];

        foreach ($plan['entries'] as $entries) {
            foreach ($entries as $type => $contents) {
                $entryCounts[$type] = ($entryCounts[$type] ?? 0) + 1;
            }
        }

        $unmatched = [];

        foreach ($plan['period_outputs'] as $periodOutput) {
            if ($periodOutput['pic_id'] === null && $periodOutput['pic_name'] !== '') {
                $unmatched[$periodOutput['pic_name']] = true;
            }
        }

        return [
            'year' => $year,
            'team_leader_id' => $teamLeaderId,
            'targets' => count($plan['targets']),
            'indicators' => count($plan['indicators']),
            'outputs' => count($plan['outputs']),
            'period_outputs' => count($plan['period_outputs']),
            'entries' => count($entryCounts),
            'entry_types' => $entryCounts,
            'pics_matched' => count($plan['pics']),
            'pics_unmatched' => array_keys($unmatched),
            'quarters' => $perQuarter,
            'warnings' => $plan['warnings'],
        ];
    }

    /**
     * @param  array<string, mixed>  $plan
     * @param  array<string, mixed>  $summary
     */
    private function persist(array $plan, int $year, Employee $leader, bool $force, array &$summary): void
    {
        DB::transaction(function () use ($plan, $year, $leader, $force, &$summary) {
            $targets = [];
            $indicators = [];
            $outputs = [];

            foreach ($plan['targets'] as $target) {
                $record = StrategicTarget::query()->firstOrNew([
                    'year' => $year,
                    'code' => $target['code'],
                ]);

                // Data lama memakai awalan "SS-"; ubah di tempat agar impor
                // ulang tidak membuat sasaran ganda.
                if (! $record->exists) {
                    $legacy = StrategicTarget::query()
                        ->where('year', $year)
                        ->where('code', 'SS-'.$target['code'])
                        ->first();

                    if ($legacy) {
                        $record = $legacy;
                        $record->code = $target['code'];
                    }
                }

                $record->fill([
                    'name' => $target['name'],
                    'sort_order' => $target['sort_order'],
                    'is_active' => true,
                ])->save();

                $targets[$target['code']] = $record;
            }

            foreach ($plan['indicators'] as $indicator) {
                $target = $targets[$indicator['target_code']] ?? null;

                if (! $target) {
                    continue;
                }

                $indicators[$indicator['code']] = PerformanceIndicator::query()->updateOrCreate(
                    [
                        'year' => $year,
                        'strategic_target_id' => $target->id,
                        'code' => $indicator['code'],
                    ],
                    [
                        'name' => $indicator['name'],
                        'sort_order' => $indicator['sort_order'],
                        'is_active' => true,
                    ],
                );
            }

            foreach ($plan['outputs'] as $output) {
                $indicator = $indicators[$output['iku_code']] ?? null;

                if (! $indicator) {
                    continue;
                }

                $outputs[$output['iku_code'].'|'.$output['code']] = PerformanceOutput::query()->updateOrCreate(
                    [
                        'performance_indicator_id' => $indicator->id,
                        'code' => $output['code'],
                    ],
                    [
                        'name' => $output['name'] !== '' ? $output['name'] : 'Rincian Output '.$output['code'],
                        'sort_order' => $output['sort_order'],
                        'is_active' => true,
                    ],
                );
            }

            $periods = [];

            foreach ($plan['period_outputs'] as $key => $periodOutput) {
                $output = $outputs[$periodOutput['iku_code'].'|'.$periodOutput['code']] ?? null;

                if (! $output) {
                    continue;
                }

                $quarter = (int) $periodOutput['quarter'];

                $period = $periods[$quarter] ??= PerformancePeriod::query()->firstOrCreate(
                    [
                        'year' => $year,
                        'quarter' => $quarter,
                    ],
                    [
                        'team_leader_id' => $leader->id,
                        'team_id' => $leader->team_id,
                    ],
                );

                $values = ['sort_order' => $output->sort_order];

                if ($periodOutput['pic_id'] !== null) {
                    $values['pic_id'] = $periodOutput['pic_id'];
                }

                if ($periodOutput['follow_up_deadline'] !== null) {
                    $values['follow_up_deadline'] = $periodOutput['follow_up_deadline'];
                }

                $savedPeriodOutput = PerformancePeriodOutput::query()->updateOrCreate(
                    [
                        'performance_period_id' => $period->id,
                        'performance_output_id' => $output->id,
                    ],
                    $values,
                );

                $entries = $plan['entries'][$key] ?? [];

                if ($entries === []) {
                    continue;
                }

                $existing = $savedPeriodOutput->entries()->count();

                if ($existing > 0 && ! $force) {
                    $summary['warnings'][] = "RO {$periodOutput['code']} triwulan {$quarter} sudah memiliki isian; impor dilewati. Gunakan --force untuk mengganti.";

                    continue;
                }

                if ($existing > 0) {
                    foreach ($savedPeriodOutput->entries()->get() as $entry) {
                        app(DeletePerformanceOutputEntryAction::class)->execute($entry);
                    }
                }

                foreach ($entries as $type => $contents) {
                    PerformanceOutputEntryType::assertValid($type);

                    PerformanceOutputEntry::query()->create([
                        'performance_period_output_id' => $savedPeriodOutput->id,
                        'type' => $type,
                        'content' => implode("\n\n", $contents),
                        'sort_order' => 1,
                    ]);
                }
            }
        });
    }

    private function normalizeContent(string $content): string
    {
        $content = str_replace(["\r\n", "\r"], "\n", $content);
        $lines = array_map('rtrim', explode("\n", $content));
        $content = trim(implode("\n", $lines));
        $content = preg_replace("/\n{3,}/", "\n\n", $content) ?? $content;

        return trim($content);
    }

    private function firstNonEmpty(array $values): string
    {
        foreach ($values as $value) {
            if (trim((string) $value) !== '') {
                return trim((string) $value);
            }
        }

        return '';
    }

    private function parseDate(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (is_numeric($value)) {
            $days = (int) $value;

            if ($days < 1) {
                return null;
            }

            return Carbon::create(1899, 12, 30)->addDays($days)->toDateString();
        }

        if (preg_match('/^(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})$/', $value, $matches)) {
            $month = self::MONTHS[mb_strtolower($matches[2])] ?? null;

            if ($month !== null) {
                return Carbon::create((int) $matches[3], $month, (int) $matches[1])->toDateString();
            }
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @return array<string, Employee>
     */
    private function employeeMap($employees): array
    {
        $map = [];

        foreach ($employees as $employee) {
            $map[$this->normalizeName($employee->name)] = $employee;
        }

        return $map;
    }

    /**
     * @param  Collection<int, Employee>  $employees
     * @param  array<string, Employee>  $employeesByName
     */
    private function matchEmployee(string $name, $employees, array $employeesByName): ?Employee
    {
        if ($name === '') {
            return null;
        }

        $normalized = $this->normalizeName($name);

        if (isset($employeesByName[$normalized])) {
            return $employeesByName[$normalized];
        }

        $baseName = $this->normalizeName(explode(',', $name)[0]);
        $matches = $employees->filter(fn (Employee $employee) => $this->normalizeName(explode(',', $employee->name)[0]) === $baseName);

        return $matches->count() === 1 ? $matches->first() : null;
    }

    private function normalizeName(string $name): string
    {
        $name = mb_strtolower($name);
        $name = preg_replace('/[^a-z0-9]+/u', '', $name) ?? $name;

        return $name;
    }

    private function strategicTargetCode(string $ikuCode): string
    {
        $parts = explode('.', $ikuCode);

        // Kode sasaran mengikuti angka pada Excel (mis. 1.1.1), tanpa awalan.
        return implode('.', array_slice($parts, 0, 3));
    }

    private function roman(int $quarter): string
    {
        return [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'][$quarter] ?? (string) $quarter;
    }

    /**
     * @param  array<string, mixed>  $entries
     */
    private function countEntries(array $entries): int
    {
        $count = 0;

        foreach ($entries as $types) {
            $count += count($types);
        }

        return $count;
    }
}
