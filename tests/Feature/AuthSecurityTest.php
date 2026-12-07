<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_percobaan_login_ke_enam_diblokir_rate_limit(): void
    {
        User::factory()->create([
            'username' => 'superadmin',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->post('/login', [
                'username' => 'superadmin',
                'password' => 'salah',
            ])->assertSessionHasErrors('username');
        }

        $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'salah',
        ])->assertStatus(429);
    }

    public function test_rate_limit_per_username_tidak_mengunci_user_lain(): void
    {
        User::factory()->create([
            'username' => 'korban',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);
        User::factory()->create([
            'username' => 'lain',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        for ($i = 1; $i <= 6; $i++) {
            $this->post('/login', ['username' => 'korban', 'password' => 'salah']);
        }

        $this->post('/login', [
            'username' => 'lain',
            'password' => 'password',
        ])->assertRedirect('/');
    }

    public function test_login_sukses_dicatat_ke_audit_log_dan_last_login_at(): void
    {
        $user = User::factory()->create([
            'username' => 'superadmin',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->post('/login', [
            'username' => 'superadmin',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.login',
            'auditable_type' => User::class,
        ]);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_login_gagal_dicatat_tanpa_mengungkap_akun(): void
    {
        User::factory()->create([
            'username' => 'superadmin',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'superadmin',
            'password' => 'salah',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertSame(
            'Username atau password salah.',
            session('errors')->first('username')
        );
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed']);
    }

    public function test_akun_nonaktif_memakai_pesan_generik_yang_sama(): void
    {
        User::factory()->create([
            'username' => 'nonaktif',
            'password' => Hash::make('password'),
            'is_active' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'username' => 'nonaktif',
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertSame(
            'Username atau password salah.',
            session('errors')->first('username')
        );
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed']);
    }

    public function test_logout_dicatat_dan_session_dibatalkan(): void
    {
        $user = User::factory()->create([
            'username' => 'superadmin',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        $this->actingAs($user);
        $this->post('/logout')->assertRedirect('/login');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'action' => 'auth.logout',
        ]);
    }
}
