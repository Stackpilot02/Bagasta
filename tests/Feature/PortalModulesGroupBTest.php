<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PortalModulesGroupBTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'agenda.view',
            'helpdesk.view',
            'generator.use',
            'pegawai.view',
            'arsip.view',
            'persuratan.view',
            'dokumentasi.view',
            'bmn.view',
            'pengumuman.view',
            'system.view_audit_log',
        ] as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }

    public function test_group_b_routes_are_auth_protected(): void
    {
        foreach ([
            'agenda.index',
            'announcement.index',
            'helpdesk.index',
            'documentation.index',
            'document-center.index',
            'generator.index',
            'generator.overtime',
            'search.global',
            'audit-log.index',
        ] as $routeName) {
            $this->get(route($routeName))->assertRedirect();
        }
    }

    public function test_authorized_user_can_access_agenda(): void
    {
        $user = User::factory()->create(['username' => 'agenda_user']);
        $user->givePermissionTo('agenda.view');

        $this->actingAs($user)->get(route('agenda.index'))->assertOk();
    }

    public function test_authorized_user_can_access_helpdesk(): void
    {
        $user = User::factory()->create(['username' => 'helpdesk_user']);
        $user->givePermissionTo('helpdesk.view');

        $this->actingAs($user)->get(route('helpdesk.index'))->assertOk();
    }

    public function test_authorized_user_can_access_generator(): void
    {
        $user = User::factory()->create(['username' => 'generator_user']);
        $user->givePermissionTo('generator.use');

        $this->actingAs($user)->get(route('generator.overtime'))->assertOk()->assertSee('Generator Lembur');
    }

    public function test_authorized_user_can_access_generator_catalog(): void
    {
        $user = User::factory()->create(['username' => 'katalog_user']);
        $user->givePermissionTo('generator.use');

        $this->actingAs($user)
            ->get(route('generator.index'))
            ->assertOk()
            ->assertSee('Inovasi Internal')
            ->assertSee('Generator Lembur')
            ->assertSee(route('generator.overtime'), false)
            ->assertSee(route('generator.index'), false);
    }

    public function test_pengelola_tanpa_generator_use_tetap_dapat_membuka_katalog_dan_form_lembur(): void
    {
        Permission::findOrCreate('generator.manage', 'web');

        $manager = User::factory()->create(['username' => 'pengelola_saja']);
        $manager->givePermissionTo('generator.manage');

        $this->actingAs($manager)
            ->get(route('generator.index'))
            ->assertOk()
            ->assertSee(route('generator.index'), false);

        $this->actingAs($manager)->get(route('generator.overtime'))->assertOk();
    }

    public function test_authorized_user_can_access_search(): void
    {
        $user = User::factory()->create(['username' => 'search_user']);
        $user->givePermissionTo('pegawai.view');

        $this->actingAs($user)->get(route('search.global'))->assertOk();
    }
}
