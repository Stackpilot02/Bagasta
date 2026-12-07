<?php

namespace App\Domain\Employee\Actions;

use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Grade;
use App\Domain\Employee\Models\Position;
use App\Domain\Employee\Models\Rank;
use App\Domain\Employee\Models\SimpegImport;
use App\Domain\Employee\Models\SimpegImportIssue;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Throwable;

/**
 * Mengimpor file hasil ekspor resmi SIMPEG BPS (.xls BIFF8 maupun .xlsx)
 * ke data pegawai BAGASTA berdasarkan pencocokan NIP 18 digit.
 */
class ImportSimpegXlsAction
{
    /**
     * Kolom wajib pada baris header ekspor Daftar Pegawai SIMPEG BPS.
     */
    private const REQUIRED_HEADERS = [
        'nip',
        'nama',
        'jabatan',
        'gol.akhir',
        'tmt gol.',
        'status',
    ];

    /**
     * Pemetaan kode golongan ASN/PPPK ke nama pangkat standar.
     */
    private const GRADE_RANK_MAP = [
        'IV/e' => 'Pembina Utama',
        'IV/d' => 'Pembina Utama Madya',
        'IV/c' => 'Pembina Utama Muda',
        'IV/b' => 'Pembina Tingkat I',
        'IV/a' => 'Pembina',
        'III/d' => 'Penata Tingkat I',
        'III/c' => 'Penata',
        'III/b' => 'Penata Muda Tingkat I',
        'III/a' => 'Penata Muda',
        'II/d' => 'Pengatur Tingkat I',
        'II/c' => 'Pengatur',
        'II/b' => 'Pengatur Muda Tingkat I',
        'II/a' => 'Pengatur Muda',
        'I/d' => 'Juru Tingkat I',
        'I/c' => 'Juru',
        'I/b' => 'Juru Muda Tingkat I',
        'I/a' => 'Juru Muda',
        'IX' => 'Golongan IX',
        'VII' => 'Golongan VII',
        'V' => 'Golongan V',
    ];

    private const RETIREMENT_AGE_YEARS = 58;

    private const KGB_CYCLE_YEARS = 2;

    public function handle(UploadedFile|string $file): SimpegImport
    {
        $path = $file instanceof UploadedFile ? $file->getRealPath() : $file;

        if (! is_string($path) || $path === '' || ! is_file($path)) {
            throw new InvalidArgumentException('Berkas ekspor SIMPEG tidak ditemukan atau tidak dapat dibaca.');
        }

        $allRows = $this->readSpreadsheetRows($path);

        if ($allRows === []) {
            throw new InvalidArgumentException('Format header file tidak sesuai dengan ekspor Daftar Pegawai SIMPEG BPS.');
        }

        $headerMap = $this->validateAndIndexHeaders($allRows[0]);
        $dataRows = array_slice($allRows, 1);

        // Saring baris kosong sepenuhnya
        $records = [];
        foreach ($dataRows as $offset => $row) {
            $joined = trim(implode('', array_map(static fn ($v) => trim((string) $v), $row)));
            if ($joined !== '') {
                $records[] = ['line' => $offset + 2, 'cells' => $row];
            }
        }

        return DB::transaction(function () use ($records, $headerMap): SimpegImport {
            $import = SimpegImport::create([
                'batch_id' => (string) Str::uuid(),
                'source' => 'simpeg_export',
                'status' => 'processing',
                'total_records' => count($records),
                'updated_records' => 0,
                'issue_records' => 0,
                'started_at' => now(),
            ]);

            $updatedRecords = 0;
            $issueRecords = 0;

            foreach ($records as $entry) {
                $lineNo = $entry['line'];
                $issues = [];
                $mapped = $this->mapRow($entry['cells'], $headerMap, $issues);

                if ($mapped === null) {
                    $issueRecords++;
                    $this->storeIssues($import, $lineNo, $issues);

                    continue;
                }

                $nip = $mapped['nip'];
                $employee = Employee::query()->where('nip', $nip)->first();

                if (! $employee) {
                    $issueRecords++;
                    SimpegImportIssue::create([
                        'simpeg_import_id' => $import->id,
                        'nip' => mb_substr($nip, 0, 30),
                        'field' => 'nip',
                        'reason' => 'NIP tidak ditemukan pada data induk BAGASTA.',
                        'received_value' => mb_substr($nip, 0, 255),
                    ]);

                    continue;
                }

                $updates = $this->buildUpdates($employee, $mapped);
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
     * Membaca baris sheet pertama dari file .xls (BIFF8 OLE2) atau .xlsx (ZIP XML).
     *
     * @return list<list<string>>
     */
    private function readSpreadsheetRows(string $path): array
    {
        $magic = (string) file_get_contents($path, false, null, 0, 8);

        if (str_starts_with($magic, "\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")) {
            return $this->readBiff8XlsRows($path);
        }

        if (str_starts_with($magic, "PK\x03\x04")) {
            return $this->readXlsxRows($path);
        }

        throw new InvalidArgumentException('Format berkas tidak didukung. Gunakan file .xls atau .xlsx hasil ekspor SIMPEG.');
    }

    /**
     * @return list<list<string>>
     */
    private function readXlsxRows(string $path): array
    {
        // ponytail: OpenSpout memerlukan ekstensi .xlsx jika path temp tanpa ekstensi
        $reader = new XlsxReader;
        $reader->open($path);

        $rows = [];

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = [];
                    foreach ($row->getCells() as $cell) {
                        $val = $cell->getValue();
                        if ($val instanceof DateTimeInterface) {
                            $cells[] = $val->format('Y-m-d');
                        } else {
                            $cells[] = trim((string) $val);
                        }
                    }
                    $rows[] = $cells;
                }

                break;
            }
        } finally {
            $reader->close();
        }

        return $rows;
    }

    /**
     * Membaca stream Workbook dari container OLE2 Compound Document (.xls BIFF8)
     * tanpa bergantung pada instalasi Excel/LibreOffice eksternal.
     *
     * @return list<list<string>>
     */
    private function readBiff8XlsRows(string $path): array
    {
        $bytes = file_get_contents($path);
        if ($bytes === false || strlen($bytes) < 512) {
            throw new InvalidArgumentException('Berkas .xls rusak atau tidak lengkap.');
        }

        $workbookStream = $this->extractOle2WorkbookStream($bytes);

        return $this->parseBiff8FirstSheet($workbookStream);
    }

    private function extractOle2WorkbookStream(string $bytes): string
    {
        $len = strlen($bytes);
        $sectorShift = unpack('v', substr($bytes, 0x1E, 2))[1];
        $miniSectorShift = unpack('v', substr($bytes, 0x20, 2))[1];
        $sectorSize = 1 << $sectorShift;
        $miniSectorSize = 1 << $miniSectorShift;

        $firstDirSector = unpack('V', substr($bytes, 0x30, 4))[1];
        $miniCutoff = unpack('V', substr($bytes, 0x38, 4))[1];
        $firstMiniFatSector = unpack('V', substr($bytes, 0x3C, 4))[1];
        $numMiniFatSectors = unpack('V', substr($bytes, 0x40, 4))[1];
        $firstDifatSector = unpack('V', substr($bytes, 0x44, 4))[1];
        $numDifatSectors = unpack('V', substr($bytes, 0x48, 4))[1];

        $difat = [];
        for ($i = 0; $i < 109; $i++) {
            $sec = unpack('V', substr($bytes, 0x4C + ($i * 4), 4))[1];
            if ($sec < 0xFFFFFFFC) {
                $difat[] = $sec;
            }
        }

        $difatSec = $firstDifatSector;
        $entriesPerDifat = ($sectorSize >> 2) - 1;
        for ($d = 0; $d < $numDifatSectors && $difatSec < 0xFFFFFFFC; $d++) {
            $offset = 512 + ($difatSec * $sectorSize);
            if ($offset + $sectorSize > $len) {
                break;
            }
            for ($i = 0; $i < $entriesPerDifat; $i++) {
                $sec = unpack('V', substr($bytes, $offset + ($i * 4), 4))[1];
                if ($sec < 0xFFFFFFFC) {
                    $difat[] = $sec;
                }
            }
            $difatSec = unpack('V', substr($bytes, $offset + ($entriesPerDifat * 4), 4))[1];
        }

        $fat = [];
        $intsPerSector = $sectorSize >> 2;
        foreach ($difat as $fatSec) {
            $offset = 512 + ($fatSec * $sectorSize);
            if ($offset + $sectorSize > $len) {
                continue;
            }
            $vals = unpack('V'.$intsPerSector, substr($bytes, $offset, $sectorSize));
            foreach ($vals as $v) {
                $fat[] = $v;
            }
        }

        $readChain = static function (int $startSec) use ($bytes, $len, $sectorSize, $fat): string {
            $out = '';
            $sec = $startSec;
            $visited = [];
            while ($sec < 0xFFFFFFFC && ! isset($visited[$sec])) {
                $visited[$sec] = true;
                $offset = 512 + ($sec * $sectorSize);
                if ($offset + $sectorSize > $len) {
                    break;
                }
                $out .= substr($bytes, $offset, $sectorSize);
                $sec = $fat[$sec] ?? 0xFFFFFFFE;
            }

            return $out;
        };

        $dirStream = $readChain($firstDirSector);
        $dirCount = intdiv(strlen($dirStream), 128);
        $rootEntry = null;
        $workbookEntry = null;

        for ($i = 0; $i < $dirCount; $i++) {
            $entry = substr($dirStream, $i * 128, 128);
            $nameLen = unpack('v', substr($entry, 0x40, 2))[1];
            $type = ord($entry[0x42]);
            if ($type === 0 || $nameLen < 2) {
                continue;
            }

            $rawName = substr($entry, 0, min(64, $nameLen - 2));
            $name = strtolower(mb_convert_encoding($rawName, 'UTF-8', 'UTF-16LE'));
            $startSec = unpack('V', substr($entry, 0x74, 4))[1];
            $size = unpack('V', substr($entry, 0x78, 4))[1];

            if ($type === 5 && $rootEntry === null) {
                $rootEntry = ['start' => $startSec, 'size' => $size];
            } elseif ($type === 2 && ($name === 'workbook' || $name === 'book')) {
                $workbookEntry = ['start' => $startSec, 'size' => $size];
            }
        }

        if ($workbookEntry === null) {
            throw new InvalidArgumentException('Stream Workbook tidak ditemukan di dalam berkas .xls.');
        }

        if ($workbookEntry['size'] >= $miniCutoff || $firstMiniFatSector >= 0xFFFFFFFE || $rootEntry === null) {
            return substr($readChain($workbookEntry['start']), 0, $workbookEntry['size']);
        }

        $miniFatRaw = $numMiniFatSectors > 0 ? $readChain($firstMiniFatSector) : '';
        $miniFat = $miniFatRaw !== '' ? array_values(unpack('V*', $miniFatRaw)) : [];
        $miniStream = $readChain($rootEntry['start']);
        $miniLen = strlen($miniStream);

        $out = '';
        $mSec = $workbookEntry['start'];
        $visited = [];
        while ($mSec < 0xFFFFFFFC && ! isset($visited[$mSec]) && strlen($out) < $workbookEntry['size']) {
            $visited[$mSec] = true;
            $offset = $mSec * $miniSectorSize;
            if ($offset + $miniSectorSize > $miniLen) {
                break;
            }
            $out .= substr($miniStream, $offset, $miniSectorSize);
            $mSec = $miniFat[$mSec] ?? 0xFFFFFFFE;
        }

        return substr($out, 0, $workbookEntry['size']);
    }

    /**
     * @return list<list<string>>
     */
    private function parseBiff8FirstSheet(string $stream): array
    {
        $len = strlen($stream);
        $pos = 0;
        $sst = [];
        $grid = [];
        $maxRow = -1;
        $maxCol = -1;
        $sheetFound = false;
        $inFirstSheet = false;

        while ($pos + 4 <= $len) {
            $recId = unpack('v', substr($stream, $pos, 2))[1];
            $recLen = unpack('v', substr($stream, $pos + 2, 2))[1];
            $pos += 4;

            if ($pos + $recLen > $len) {
                break;
            }

            $data = substr($stream, $pos, $recLen);
            $pos += $recLen;

            // BOF (0x0809)
            if ($recId === 0x0809 && $recLen >= 4) {
                $substreamType = unpack('v', substr($data, 2, 2))[1];
                if ($substreamType === 0x0010) {
                    if ($sheetFound) {
                        break;
                    }
                    $sheetFound = true;
                    $inFirstSheet = true;
                } else {
                    $inFirstSheet = false;
                }

                continue;
            }

            // EOF (0x000A)
            if ($recId === 0x000A && $inFirstSheet) {
                break;
            }

            // SST - Shared String Table (0x00FC) beserta CONTINUE (0x003C)
            if ($recId === 0x00FC) {
                $chunks = [$data];
                while ($pos + 4 <= $len) {
                    $nextId = unpack('v', substr($stream, $pos, 2))[1];
                    if ($nextId !== 0x003C) {
                        break;
                    }
                    $nextLen = unpack('v', substr($stream, $pos + 2, 2))[1];
                    $pos += 4;
                    $chunks[] = substr($stream, $pos, $nextLen);
                    $pos += $nextLen;
                }
                $sst = $this->parseBiff8Sst($chunks);

                continue;
            }

            if (! $inFirstSheet) {
                continue;
            }

            // LABELSST (0x00FD)
            if ($recId === 0x00FD && $recLen >= 10) {
                $row = unpack('v', substr($data, 0, 2))[1];
                $col = unpack('v', substr($data, 2, 2))[1];
                $sstIdx = unpack('V', substr($data, 6, 4))[1];
                $grid[$row][$col] = trim((string) ($sst[$sstIdx] ?? ''));
                $maxRow = max($maxRow, $row);
                $maxCol = max($maxCol, $col);

                continue;
            }

            // LABEL (0x0204)
            if ($recId === 0x0204 && $recLen >= 9) {
                $row = unpack('v', substr($data, 0, 2))[1];
                $col = unpack('v', substr($data, 2, 2))[1];
                $charCount = unpack('v', substr($data, 6, 2))[1];
                $flags = ord($data[8]);
                $is16Bit = ($flags & 0x01) !== 0;
                $raw = substr($data, 9, $is16Bit ? $charCount * 2 : $charCount);
                $val = $is16Bit
                    ? mb_convert_encoding($raw, 'UTF-8', 'UTF-16LE')
                    : mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
                $grid[$row][$col] = trim($val);
                $maxRow = max($maxRow, $row);
                $maxCol = max($maxCol, $col);

                continue;
            }

            // RK (0x027E)
            if ($recId === 0x027E && $recLen >= 10) {
                $row = unpack('v', substr($data, 0, 2))[1];
                $col = unpack('v', substr($data, 2, 2))[1];
                $rk = unpack('V', substr($data, 6, 4))[1];
                $grid[$row][$col] = $this->formatNumericCell($this->decodeRkValue($rk));
                $maxRow = max($maxRow, $row);
                $maxCol = max($maxCol, $col);

                continue;
            }

            // MULRK (0x00BD)
            if ($recId === 0x00BD && $recLen >= 12) {
                $row = unpack('v', substr($data, 0, 2))[1];
                $firstCol = unpack('v', substr($data, 2, 2))[1];
                $lastCol = unpack('v', substr($data, $recLen - 2, 2))[1];
                $count = $lastCol - $firstCol + 1;
                for ($i = 0; $i < $count; $i++) {
                    $itemOffset = 4 + ($i * 6);
                    if ($itemOffset + 6 > $recLen - 2) {
                        break;
                    }
                    $rk = unpack('V', substr($data, $itemOffset + 2, 4))[1];
                    $col = $firstCol + $i;
                    $grid[$row][$col] = $this->formatNumericCell($this->decodeRkValue($rk));
                    $maxCol = max($maxCol, $col);
                }
                $maxRow = max($maxRow, $row);

                continue;
            }

            // NUMBER (0x0203)
            if ($recId === 0x0203 && $recLen >= 14) {
                $row = unpack('v', substr($data, 0, 2))[1];
                $col = unpack('v', substr($data, 2, 2))[1];
                $num = unpack('e', substr($data, 6, 8))[1];
                $grid[$row][$col] = $this->formatNumericCell($num);
                $maxRow = max($maxRow, $row);
                $maxCol = max($maxCol, $col);
            }
        }

        if ($maxRow < 0 || $maxCol < 0) {
            return [];
        }

        $rows = [];
        for ($r = 0; $r <= $maxRow; $r++) {
            $rowCells = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $rowCells[] = $grid[$r][$c] ?? '';
            }
            $rows[] = $rowCells;
        }

        return $rows;
    }

    /**
     * @param  list<string>  $chunks
     * @return list<string>
     */
    private function parseBiff8Sst(array $chunks): array
    {
        if ($chunks === [] || strlen($chunks[0]) < 8) {
            return [];
        }

        $uniqueCount = unpack('V', substr($chunks[0], 4, 4))[1];
        $chunkIdx = 0;
        $offset = 8;
        $chunkCount = count($chunks);

        $advanceChunk = static function () use (&$chunkIdx, &$offset, $chunks, $chunkCount): bool {
            while ($chunkIdx < $chunkCount && $offset >= strlen($chunks[$chunkIdx])) {
                $chunkIdx++;
                $offset = 0;
            }

            return $chunkIdx < $chunkCount;
        };

        $readBytes = static function (int $n) use (&$chunkIdx, &$offset, $chunks, $advanceChunk): string {
            $buf = '';
            while (strlen($buf) < $n && $advanceChunk()) {
                $avail = strlen($chunks[$chunkIdx]) - $offset;
                $take = min($n - strlen($buf), $avail);
                $buf .= substr($chunks[$chunkIdx], $offset, $take);
                $offset += $take;
            }

            return $buf;
        };

        $strings = [];
        for ($s = 0; $s < $uniqueCount; $s++) {
            if (! $advanceChunk()) {
                break;
            }

            $hdr = $readBytes(3);
            if (strlen($hdr) < 3) {
                break;
            }

            $charCount = unpack('v', substr($hdr, 0, 2))[1];
            $flags = ord($hdr[2]);
            $is16Bit = ($flags & 0x01) !== 0;
            $hasExt = ($flags & 0x04) !== 0;
            $hasRich = ($flags & 0x08) !== 0;

            $richRuns = $hasRich ? unpack('v', $readBytes(2))[1] : 0;
            $extSize = $hasExt ? unpack('V', $readBytes(4))[1] : 0;

            $remaining = $charCount;
            $strOut = '';

            while ($remaining > 0 && $advanceChunk()) {
                $availBytes = strlen($chunks[$chunkIdx]) - $offset;
                $bytesPerChar = $is16Bit ? 2 : 1;
                $availChars = intdiv($availBytes, $bytesPerChar);

                if ($availChars === 0) {
                    $chunkIdx++;
                    $offset = 0;
                    if (! $advanceChunk()) {
                        break;
                    }
                    $contFlags = ord($chunks[$chunkIdx][$offset]);
                    $offset++;
                    $is16Bit = ($contFlags & 0x01) !== 0;

                    continue;
                }

                $takeChars = min($remaining, $availChars);
                $takeBytes = $takeChars * $bytesPerChar;
                $segment = substr($chunks[$chunkIdx], $offset, $takeBytes);
                $offset += $takeBytes;
                $remaining -= $takeChars;

                $strOut .= $is16Bit
                    ? mb_convert_encoding($segment, 'UTF-8', 'UTF-16LE')
                    : mb_convert_encoding($segment, 'UTF-8', 'ISO-8859-1');

                if ($remaining > 0) {
                    $chunkIdx++;
                    $offset = 0;
                    if ($advanceChunk()) {
                        $contFlags = ord($chunks[$chunkIdx][$offset]);
                        $offset++;
                        $is16Bit = ($contFlags & 0x01) !== 0;
                    }
                }
            }

            $skipBytes = ($richRuns * 4) + $extSize;
            if ($skipBytes > 0) {
                $readBytes($skipBytes);
            }

            $strings[] = $strOut;
        }

        return $strings;
    }

    private function decodeRkValue(int $rk): float|int
    {
        // Konversi unsigned 32-bit ke signed 32-bit
        $signed = $rk >= 0x80000000 ? $rk - 0x100000000 : $rk;
        $isDiv100 = ($rk & 0x01) !== 0;
        $isInt = ($rk & 0x02) !== 0;

        if ($isInt) {
            $val = $signed >> 2;

            return $isDiv100 ? ($val / 100) : $val;
        }

        $hiBytes = pack('V', $rk & 0xFFFFFFFC);
        $num = unpack('e', "\x00\x00\x00\x00".$hiBytes)[1];

        return $isDiv100 ? ($num / 100.0) : $num;
    }

    private function formatNumericCell(float|int $num): string
    {
        if (is_int($num) || floor($num) === $num) {
            return (string) (int) $num;
        }

        return rtrim(rtrim(number_format($num, 6, '.', ''), '0'), '.');
    }

    /**
     * Memvalidasi baris header terhadap kolom wajib SIMPEG dan mengembalikan indeks kolom.
     *
     * @param  list<string>  $headerCells
     * @return array<string, int>
     */
    private function validateAndIndexHeaders(array $headerCells): array
    {
        $map = [];
        foreach ($headerCells as $index => $label) {
            $normalized = strtolower((string) preg_replace('/\s+/', ' ', trim($label)));
            if ($normalized !== '' && ! array_key_exists($normalized, $map)) {
                $map[$normalized] = $index;
            }
        }

        foreach (self::REQUIRED_HEADERS as $required) {
            if (! array_key_exists($required, $map)) {
                throw new InvalidArgumentException(
                    'Format header file tidak sesuai dengan ekspor Daftar Pegawai SIMPEG BPS.'
                );
            }
        }

        return $map;
    }

    /**
     * @param  list<string>  $row
     * @param  array<string, int>  $headerMap
     * @param  array<string, list<string>>  $issues
     * @return array<string, ?string>|null
     */
    private function mapRow(array $row, array $headerMap, array &$issues): ?array
    {
        $cell = static function (string $header) use ($row, $headerMap): string {
            $idx = $headerMap[$header] ?? null;

            return $idx !== null ? trim((string) ($row[$idx] ?? '')) : '';
        };

        $nip = $cell('nip');
        $name = $cell('nama');

        if ($nip === '' || $name === '') {
            $issues['record'][] = 'Baris tidak memiliki NIP atau Nama yang valid.';

            return null;
        }

        $nipBps = $cell('nip bps');

        return [
            'nip' => $nip,
            'old_nip' => $nipBps !== '' ? $nipBps : null,
            'name' => $name,
            'position_name' => $cell('jabatan'),
            'grade_code' => $cell('gol.akhir'),
            'rank_start_date' => $this->parseDate($cell('tmt gol.')),
            'cpns_start_date' => $this->parseDate($cell('tmt cpns')),
            'employment_status' => $this->normalizeStatus($cell('status')),
            'education' => $this->normalizeEducation($cell('pend.(sk)')),
            'birth_date' => $this->parseDate($cell('tgl.lahir')),
            'gender' => $this->normalizeGender($cell('jk')),
            'username' => $cell('username'),
        ];
    }

    /**
     * @param  array<string, ?string>  $data
     * @return array<string, mixed>
     */
    private function buildUpdates(Employee $employee, array $data): array
    {
        $updates = [
            'name' => $data['name'],
        ];

        if ($data['employment_status'] !== null) {
            $updates['employment_status'] = $data['employment_status'];
        }

        if ($data['old_nip'] !== null) {
            $updates['old_nip'] = $data['old_nip'];
        }

        if ($data['education'] !== null) {
            $updates['education'] = $data['education'];
        }

        if ($data['birth_date'] !== null) {
            $updates['birth_date'] = $data['birth_date'];
        }

        if ($data['gender'] !== null) {
            $updates['gender'] = $data['gender'];
        }

        if ($data['cpns_start_date'] !== null) {
            $updates['cpns_start_date'] = $data['cpns_start_date'];
        }

        if ($data['rank_start_date'] !== null) {
            $updates['rank_start_date'] = $data['rank_start_date'];
        }

        if ($data['username'] !== null && $data['username'] !== '') {
            $updates['email'] = strtolower($data['username']).'@bps.go.id';
        }

        if ($data['position_name'] !== null && $data['position_name'] !== '') {
            $position = Position::query()->firstOrCreate(
                ['name' => $data['position_name']],
                ['is_active' => true]
            );
            $updates['position_id'] = $position->id;
        }

        if ($data['grade_code'] !== null && $data['grade_code'] !== '') {
            $gradeCode = $data['grade_code'];
            $grade = Grade::query()->firstOrCreate(
                ['code' => $gradeCode],
                ['name' => "Golongan {$gradeCode}"]
            );
            $updates['grade_id'] = $grade->id;

            $rankName = self::GRADE_RANK_MAP[$gradeCode] ?? null;
            if ($rankName !== null) {
                $rank = Rank::query()->firstOrCreate(
                    ['code' => $gradeCode],
                    ['name' => $rankName]
                );
                $updates['rank_id'] = $rank->id;
            }
        }

        $effectiveStatus = $data['employment_status'] ?? $employee->employment_status;

        if (! $employee->next_salary_review_date) {
            $nextKgb = $this->computeNextSalaryReviewDate(
                $data['rank_start_date'] ?? $employee->rank_start_date?->format('Y-m-d'),
                $data['cpns_start_date'] ?? $employee->cpns_start_date?->format('Y-m-d')
            );
            if ($nextKgb !== null) {
                $updates['next_salary_review_date'] = $nextKgb;
            }
        }

        if (in_array($effectiveStatus, ['PNS', 'PPPK'], true) && ! $employee->retirement_date) {
            $birthDate = $data['birth_date'] ?? $employee->birth_date?->format('Y-m-d');
            $retirement = $this->computeRetirementDate($birthDate);
            if ($retirement !== null) {
                $updates['retirement_date'] = $retirement;
            }
        }

        return $updates;
    }

    private function parseDate(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $valueStr = trim($value);
        if ($valueStr === '') {
            return null;
        }

        foreach (['d-m-Y', 'Y-m-d', 'd/m/Y', 'Y/m/d'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat('!'.$fmt, $valueStr);
                if ($dt !== false && $dt->format($fmt) === $valueStr) {
                    return $dt->format('Y-m-d');
                }
            } catch (Throwable) {
            }
        }

        try {
            return Carbon::parse($valueStr)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function normalizeStatus(string $status): ?string
    {
        $normalized = strtoupper(trim($status));
        if ($normalized === '') {
            return null;
        }

        return in_array($normalized, ['PNS', 'PPPK', 'CPNS'], true) ? $normalized : 'Lainnya';
    }

    private function normalizeEducation(string $edu): ?string
    {
        $edu = trim((string) preg_replace('/\s+/', ' ', $edu));

        return $edu !== '' ? $edu : null;
    }

    private function normalizeGender(string $jk): ?string
    {
        $jk = strtoupper(trim($jk));
        if (in_array($jk, ['LK', 'L'], true)) {
            return 'L';
        }
        if (in_array($jk, ['PR', 'P'], true)) {
            return 'P';
        }

        return null;
    }

    private function computeNextSalaryReviewDate(?string $rankStart, ?string $cpnsStart): ?string
    {
        $base = $rankStart ?? $cpnsStart;
        if ($base === null) {
            return null;
        }

        try {
            $date = Carbon::parse($base)->startOfDay();
        } catch (Throwable) {
            return null;
        }

        $today = Carbon::today();
        while ($date->lte($today)) {
            $date = $date->copy()->addYears(self::KGB_CYCLE_YEARS);
        }

        return $date->format('Y-m-d');
    }

    private function computeRetirementDate(?string $birthDate): ?string
    {
        if ($birthDate === null) {
            return null;
        }

        try {
            $birth = Carbon::parse($birthDate)->startOfDay();
        } catch (Throwable) {
            return null;
        }

        return $birth->copy()->addYears(self::RETIREMENT_AGE_YEARS)->startOfMonth()->addMonth()->format('Y-m-d');
    }

    /**
     * @param  array<string, list<string>>  $issues
     */
    private function storeIssues(SimpegImport $import, int $lineNo, array $issues, ?string $nip = null): void
    {
        foreach ($issues as $field => $messages) {
            SimpegImportIssue::create([
                'simpeg_import_id' => $import->id,
                'nip' => $nip,
                'field' => mb_substr($field.' (baris '.$lineNo.')', 0, 64),
                'reason' => implode(' ', $messages),
                'received_value' => null,
            ]);
        }
    }
}
