<?php

namespace Tests\Feature;

use App\Domain\Employee\Models\Employee;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeMei2026SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_imports_and_updates_employees(): void
    {
        $this->artisan('db:seed', ['--class' => 'EmployeeMei2026Seeder', '--force' => true])->assertSuccessful();

        // baru: Agusten Henro Rumahorbo (NIP 199408092022031003) — file mengandung 21 pegawai
        $agusten = Employee::query()->where('nip', '199408092022031003')->firstOrFail();
        $this->assertSame('Agusten Henro Rumahorbo, A.Md.', $agusten->name);
        $this->assertSame('PNS', $agusten->employment_status);

        // diperbarui: Lukmi Hidayat memiliki TMT Gol 01-03-2026
        $lukmi = Employee::query()->where('nip', '199512162019121001')->firstOrFail();
        $this->assertSame('Lukmi Hidayat, S.Tr.Stat.', $lukmi->name);
        $this->assertNotNull($lukmi->rank_start_date);

        // Super Admin placeholder bukan pegawai
        $this->assertFalse(Employee::query()->where('nip', '000000000000000000')->exists());
    }

    public function test_seeder_updates_existing_employee_data(): void
    {
        $this->artisan('db:seed', ['--class' => 'EmployeeMei2026Seeder', '--force' => true])->assertSuccessful();

        $lukmi = Employee::query()->where('nip', '199512162019121001')->firstOrFail();

        $this->assertSame('Lukmi Hidayat, S.Tr.Stat.', $lukmi->name);
        $this->assertSame('PNS', $lukmi->employment_status);
        $this->assertNotNull($lukmi->rank_start_date);
    }
}
