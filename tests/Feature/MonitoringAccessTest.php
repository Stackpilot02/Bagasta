<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MonitoringAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_tamu_diarahkan_ke_login_dan_pengguna_tanpa_izin_ditolak(): void
    {
        $this->get('/monitoring')->assertRedirect('/login');

        $user = User::factory()->create(['username' => 'tanpa_monitoring']);

        $this->actingAs($user)->get('/monitoring')->assertForbidden();
    }

    public function test_pimpinan_dan_ketua_tim_mendapat_izin_monitoring(): void
    {
        $this->seed(RbacSeeder::class);

        $pimpinan = User::factory()->create(['username' => 'pimpinan_uji']);
        $pimpinan->assignRole('Pimpinan');

        $ketua = User::factory()->create(['username' => 'ketua_uji']);
        $ketua->assignRole('Ketua Tim');

        $pegawai = User::factory()->create(['username' => 'pegawai_uji']);
        $pegawai->assignRole('Pegawai');

        $this->assertTrue($pimpinan->can('monitoring.view'));
        $this->assertFalse($pimpinan->can('monitoring.manage'));
        $this->assertTrue($ketua->can('monitoring.view'));
        $this->assertTrue($ketua->can('monitoring.manage'));
        $this->assertFalse($pegawai->can('monitoring.view'));

        $this->actingAs($pimpinan)->get('/monitoring')->assertOk()->assertSee('Monitoring');
    }
}
