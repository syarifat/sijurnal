<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_ganti_password_butuh_password_lama_yang_benar(): void
    {
        $user = User::create(['name' => 'Admin', 'username' => 'admin', 'password' => 'lama123', 'role' => 'admin']);

        $this->actingAs($user)->put('/password', ['password_lama' => 'salah', 'password' => 'baru123', 'password_confirmation' => 'baru123'])
            ->assertSessionHasErrors('password_lama');

        $this->actingAs($user)->put('/password', ['password_lama' => 'lama123', 'password' => 'baru123', 'password_confirmation' => 'baru123'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('baru123', $user->fresh()->password));
    }
}
