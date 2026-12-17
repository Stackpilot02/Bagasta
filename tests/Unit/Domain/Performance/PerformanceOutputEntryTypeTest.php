<?php

namespace Tests\Unit\Domain\Performance;

use App\Domain\Performance\Models\PerformanceOutputEntry;
use App\Domain\Performance\Support\PerformanceOutputEntryType;
use InvalidArgumentException;
use Tests\TestCase;

class PerformanceOutputEntryTypeTest extends TestCase
{
    public function test_labels_memuat_lima_jenis_isian(): void
    {
        $labels = PerformanceOutputEntryType::labels();

        $this->assertCount(5, $labels);
        $this->assertSame([
            PerformanceOutputEntry::TYPE_ACTIVITY => 'Kegiatan',
            PerformanceOutputEntry::TYPE_OBSTACLE => 'Kendala',
            PerformanceOutputEntry::TYPE_SOLUTION => 'Solusi',
            PerformanceOutputEntry::TYPE_FOLLOW_UP => 'Tindak Lanjut',
            PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP => 'Rencana Tindak Lanjut Triwulan Sebelumnya',
        ], $labels);
        $this->assertSame('Kegiatan', PerformanceOutputEntryType::label(PerformanceOutputEntry::TYPE_ACTIVITY));
    }

    public function test_short_label_meringkas_jenis_tindak_lanjut_triwulan_sebelumnya(): void
    {
        $this->assertSame(
            'RTL TW Lalu',
            PerformanceOutputEntryType::shortLabel(PerformanceOutputEntry::TYPE_PREVIOUS_QUARTER_FOLLOW_UP),
        );
        $this->assertSame(
            'Kegiatan',
            PerformanceOutputEntryType::shortLabel(PerformanceOutputEntry::TYPE_ACTIVITY),
        );
    }

    public function test_jenis_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Jenis isian kinerja tidak valid.');

        PerformanceOutputEntryType::assertValid('jenis_tidak_dikenal');
    }

    public function test_label_jenis_tidak_dikenal_ditolak(): void
    {
        $this->expectException(InvalidArgumentException::class);

        PerformanceOutputEntryType::label('jenis_tidak_dikenal');
    }
}
