<?php

namespace Tests\Unit\Domain\Performance;

use App\Domain\Performance\Models\StrategicTarget;
use Tests\TestCase;

class StrategicTargetCodeTest extends TestCase
{
    public function test_display_code_menghapus_awalan_ss(): void
    {
        $this->assertSame('01', (new StrategicTarget(['code' => 'SS-01']))->display_code);
        $this->assertSame('02', (new StrategicTarget(['code' => 'SS 02']))->display_code);
        $this->assertSame('03', (new StrategicTarget(['code' => 'ss-03']))->display_code);
    }

    public function test_display_code_mempertahankan_kode_lain(): void
    {
        $this->assertSame('IKU-07', (new StrategicTarget(['code' => 'IKU-07']))->display_code);
        $this->assertSame('K-01', (new StrategicTarget(['code' => 'K-01']))->display_code);
        $this->assertSame('', (new StrategicTarget(['code' => '']))->display_code);
    }
}
