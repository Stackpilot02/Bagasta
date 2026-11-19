<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_identifier_autentikasi_adalah_primary_key_numerik(): void
    {
        $user = User::factory()->create([
            'username' => 'superadmin',
            'password' => Hash::make('password'),
        ]);

        $this->assertSame('id', $user->getAuthIdentifierName());
        $this->assertSame($user->id, $user->getAuthIdentifier());
        $this->assertIsInt($user->getAuthIdentifier());
    }

    public function test_login_menyimpan_id_pengguna_numerik_di_sesi(): void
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

        $this->assertSame($user->id, auth()->id());
    }
}
