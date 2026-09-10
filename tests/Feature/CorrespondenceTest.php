<?php

namespace Tests\Feature;

use App\Domain\Correspondence\Models\BastLetter;
use App\Domain\Correspondence\Models\DutyLetter;
use App\Domain\Correspondence\Models\IncomingLetter;
use App\Domain\Correspondence\Models\OutgoingLetter;
use App\Domain\Correspondence\Models\SkLetter;
use App\Domain\Correspondence\Models\SpdLetter;
use App\Livewire\Portal\Correspondence\CorrespondenceIndex;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CorrespondenceTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Permission::findOrCreate('persuratan.view', 'web');
        Permission::findOrCreate('persuratan.manage', 'web');
        Permission::findOrCreate('file.download', 'web');

        $this->user = User::factory()->create(['username' => 'surat_admin']);
        $this->user->givePermissionTo(['persuratan.view', 'persuratan.manage', 'file.download']);
    }

    public function test_user_can_view_correspondence_dashboard_and_counts(): void
    {
        IncomingLetter::create([
            'letter_number' => '400.12/702/2026',
            'letter_date' => '2026-05-11',
            'received_date' => '2026-05-11',
            'sender' => 'Dinas Kependudukan',
            'subject' => 'Penyampaian Data Agregat',
        ]);

        OutgoingLetter::create([
            'letter_number' => 'B-0286D/1221/KU.320/2026',
            'letter_date' => '2026-06-17',
            'recipient' => 'PPK',
            'subject' => 'Pembayaran Belanja ATK',
        ]);

        SkLetter::create([
            'letter_number' => '161 Tahun 2026',
            'letter_date' => '2026-05-01',
            'recipient' => 'Pegawai Terkait',
            'subject' => 'Penetapan Tim Kerja',
        ]);

        Livewire::actingAs($this->user)
            ->test(CorrespondenceIndex::class)
            ->assertSee('Menu Utama')
            ->assertSee('Surat Masuk')
            ->assertSee('Surat Keluar')
            ->assertSee('Surat SK')
            ->assertSee('400.12/702/2026')
            ->assertSee('B-0286D/1221/KU.320/2026');
    }

    public function test_user_can_create_sk_letter_with_auto_generated_number(): void
    {
        Livewire::actingAs($this->user)
            ->test(CorrespondenceIndex::class)
            ->call('setTab', 'sk')
            ->call('openCreate')
            ->assertSet('showForm', true)
            ->set('autoGenerateNumber', true)
            ->set('letterDate', '2026-05-10')
            ->set('party', 'Semua Pegawai')
            ->set('subject', 'SK Pembentukan Tim ZI')
            ->call('save')
            ->assertSet('showForm', false);

        $this->assertDatabaseHas('sk_letters', [
            'recipient' => 'Semua Pegawai',
            'subject' => 'SK Pembentukan Tim ZI',
        ]);
    }

    public function test_user_can_create_bast_letter(): void
    {
        Livewire::actingAs($this->user)
            ->test(CorrespondenceIndex::class)
            ->call('setTab', 'bast')
            ->call('openCreate')
            ->set('letterNumber', 'BAST/001/2026')
            ->set('letterDate', '2026-06-01')
            ->set('bastType', 'BAST Pengadaan Barang')
            ->set('subject', 'Serah Terima Laptop Dinas')
            ->call('save');

        $this->assertDatabaseHas('bast_letters', [
            'letter_number' => 'BAST/001/2026',
            'bast_type' => 'BAST Pengadaan Barang',
        ]);
    }

    public function test_user_can_create_spd_letter(): void
    {
        Livewire::actingAs($this->user)
            ->test(CorrespondenceIndex::class)
            ->call('setTab', 'spd')
            ->call('openCreate')
            ->set('autoGenerateNumber', true)
            ->set('letterDate', '2026-07-01')
            ->set('party', 'Ahmad S.P.')
            ->set('departureDate', '2026-07-02')
            ->set('returnDate', '2026-07-04')
            ->set('subject', 'Perjalanan Dinas Monitoring')
            ->call('save');

        $this->assertDatabaseHas('spd_letters', [
            'recipient' => 'Ahmad S.P.',
            'subject' => 'Perjalanan Dinas Monitoring',
        ]);
    }

    public function test_user_can_create_duty_letter(): void
    {
        Livewire::actingAs($this->user)
            ->test(CorrespondenceIndex::class)
            ->call('setTab', 'duty')
            ->call('openCreate')
            ->set('autoGenerateNumber', true)
            ->set('letterDate', '2026-08-01')
            ->set('party', 'Budi Santoso')
            ->set('subject', 'Surat Tugas Survei Pertanian')
            ->call('save');

        $this->assertDatabaseHas('duty_letters', [
            'employee_name' => 'Budi Santoso',
            'subject' => 'Surat Tugas Survei Pertanian',
        ]);
    }
}
