<?php

namespace Tests\Feature;

use App\Domain\Archive\Models\ArchiveCategory;
use App\Domain\Asset\Models\Asset;
use App\Domain\Asset\Models\Room;
use App\Domain\Employee\Models\Employee;
use App\Domain\Employee\Models\Team;
use App\Domain\Shared\Models\File;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalModulesGroupATest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        Storage::fake('local');

        $team = Team::create([
            'code' => 'TST',
            'name' => 'Tim Test',
            'is_active' => true,
        ]);

        $employee = Employee::create([
            'nip' => '198801012020011001',
            'name' => 'Pengguna Test',
            'team_id' => $team->id,
            'employment_status' => 'Aktif',
            'is_active' => true,
        ]);

        $this->user = User::unguarded(fn () => User::create([
            'name' => 'Pengguna Test',
            'username' => 'tester',
            'email' => 'tester@bagasta.local',
            'password' => bcrypt('password'),
            'employee_id' => $employee->id,
            'is_active' => true,
        ]));

        $this->user->givePermissionTo([
            'pegawai.view',
            'bmn.view',
            'arsip.view',
            'persuratan.view',
            'perlengkapan.view',
            'file.download',
        ]);
    }

    public function test_group_a_routes_are_auth_protected(): void
    {
        foreach (['/kepegawaian', '/bmn', '/perlengkapan', '/arsip', '/persuratan'] as $uri) {
            $this->get($uri)->assertRedirect('/login');
        }
    }

    public function test_authorized_user_can_view_employee_directory(): void
    {
        $this->actingAs($this->user)
            ->get('/kepegawaian')
            ->assertOk()
            ->assertSee('Direktori Pegawai')
            ->assertSee('Pengguna Test');
    }

    public function test_authorized_user_can_view_bmn_index(): void
    {
        $room = Room::create([
            'code' => 'R01',
            'name' => 'Ruang Utama',
            'is_active' => true,
        ]);

        Asset::create([
            'asset_code' => '3100101001',
            'nup' => '1',
            'name' => 'Laptop Dinas',
            'room_id' => $room->id,
            'condition' => 'Baik',
        ]);

        $this->actingAs($this->user)
            ->get('/bmn')
            ->assertOk()
            ->assertSee('Barang Milik Negara')
            ->assertSee('Laptop Dinas');
    }

    public function test_authorized_user_can_view_archive_index_and_download_private_file(): void
    {
        Storage::disk('local')->put('archives/test.pdf', 'dummy');

        $file = File::create([
            'uuid' => (string) Str::uuid(),
            'original_name' => 'test.pdf',
            'storage_disk' => 'local',
            'storage_path' => 'archives/test.pdf',
            'mime_type' => 'application/pdf',
            'extension' => 'pdf',
            'size_bytes' => 5,
            'uploaded_by' => $this->user->id,
        ]);

        ArchiveCategory::create([
            'code' => 'UMUM',
            'name' => 'Umum',
        ]);

        $this->actingAs($this->user)
            ->get('/arsip')
            ->assertOk()
            ->assertSee('Arsip Digital');

        $this->actingAs($this->user)
            ->get(route('files.download', $file))
            ->assertOk();
    }
}
