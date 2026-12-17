<?php

namespace App\Domain\Correspondence\Actions;

use App\Domain\Correspondence\Models\BastLetter;
use App\Domain\Correspondence\Models\DutyLetter;
use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Correspondence\Models\SkLetter;
use App\Domain\Correspondence\Models\SpdLetter;
use App\Domain\Shared\Actions\StoreFile;
use App\Domain\Shared\Support\FileSource;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

/**
 * Menyimpan surat baru atau memperbarui surat yang sudah ada beserta berkasnya.
 */
class SaveLetterAction
{
    public function __construct(private readonly StoreFile $storeFile)
    {
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(
        string $letterType,
        array $data,
        ?UploadedFile $file = null,
        ?int $editingId = null,
        ?int $userId = null,
    ): IncomingLetter|OutgoingLetter|SkLetter|BastLetter|SpdLetter|DutyLetter {
        $modelClass = $this->modelClassFor($letterType);
        $payload = $this->payloadFor($letterType, $data);

        if ($file !== null) {
            $stored = $this->storeFile->handle(
                $file,
                'letters',
                'persuratan',
                FileSource::labelFor('persuratan', $this->labelFor($letterType)),
                ($data['external_url'] ?? null) ?: null,
                $userId,
            );
            $payload['file_id'] = $stored->id;
        }

        if ($editingId !== null) {
            $letter = $modelClass::findOrFail($editingId);
            $letter->update($payload);

            if ($file === null) {
                $letter->file?->update(['external_url' => ($data['external_url'] ?? null) ?: null]);
            }

            return $letter;
        }

        return $modelClass::create($payload);
    }

    /**
     * @return class-string<IncomingLetter|OutgoingLetter|SkLetter|BastLetter|SpdLetter|DutyLetter>
     */
    private function modelClassFor(string $letterType): string
    {
        return match ($letterType) {
            'incoming' => IncomingLetter::class,
            'outgoing' => OutgoingLetter::class,
            'sk' => SkLetter::class,
            'bast' => BastLetter::class,
            'spd' => SpdLetter::class,
            'duty' => DutyLetter::class,
            default => throw new InvalidArgumentException("Jenis surat tidak dikenal: {$letterType}"),
        };
    }

    private function labelFor(string $letterType): string
    {
        return match ($letterType) {
            'incoming' => 'Surat Masuk',
            'outgoing' => 'Surat Keluar',
            'sk' => 'Surat Keputusan',
            'bast' => 'BAST',
            'spd' => 'SPD',
            'duty' => 'Surat Tugas',
        };
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function payloadFor(string $letterType, array $data): array
    {
        return match ($letterType) {
            'incoming' => [
                'letter_number' => $data['letter_number'],
                'letter_date' => $data['letter_date'],
                'received_date' => $data['received_date'],
                'sender' => $data['sender'],
                'subject' => $data['subject'],
            ],
            'outgoing' => [
                'letter_number' => $data['letter_number'],
                'letter_date' => $data['letter_date'],
                'recipient' => $data['recipient'],
                'subject' => $data['subject'],
            ],
            'sk' => [
                'letter_number' => $data['letter_number'],
                'letter_date' => $data['letter_date'],
                'recipient' => ($data['recipient'] ?? null) ?: null,
                'subject' => $data['subject'],
            ],
            'bast' => [
                'letter_number' => $data['letter_number'],
                'letter_date' => $data['letter_date'],
                'bast_type' => $data['bast_type'],
                'subject' => $data['subject'],
            ],
            'spd' => [
                'letter_number' => $data['letter_number'],
                'letter_date' => $data['letter_date'],
                'recipient' => $data['recipient'],
                'departure_date' => ($data['departure_date'] ?? null) ?: null,
                'return_date' => ($data['return_date'] ?? null) ?: null,
                'subject' => $data['subject'],
            ],
            'duty' => [
                'letter_number' => $data['letter_number'],
                'letter_date' => $data['letter_date'],
                'employee_name' => $data['employee_name'],
                'subject' => $data['subject'],
            ],
        };
    }
}
