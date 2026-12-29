<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    private function dataOwner(): array
    {
        return [
            'nama' => 'Eja',
            'email' => 'eja@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'nama_usaha' => 'Tani Makmur',
            'alamat' => 'Sleman',
            'deskripsi' => 'Kebun cabai',
        ];
    }

    public function test_new_users_can_register(): void
    {
        $this->post('/register', $this->dataOwner() + ['peran' => 'pekerja'])
            ->assertRedirect(route('dashboard'));

        $user = auth()->user();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('password', $user->kata_sandi));
        $usaha = $user->usahaDimiliki()->sole();
        $this->assertSame('Tani Makmur', $usaha->nama_usaha);
        $this->assertDatabaseHas('anggota_usaha', [
            'pengguna_id' => $user->id, 'usaha_id' => $usaha->id,
            'peran' => 'pemilik', 'status' => 'aktif',
        ]);
    }

    public function test_empty_form_returns_indonesian_errors(): void
    {
        $this->post('/register')->assertSessionHasErrors([
            'nama' => 'Nama lengkap wajib diisi.',
            'nama_usaha' => 'Nama usaha wajib diisi.',
            'email', 'password',
        ]);
        $this->assertDatabaseCount('pengguna', 0);
    }

    public function test_duplicate_email_and_password_mismatch_are_rejected(): void
    {
        $data = $this->dataOwner();
        \App\Models\User::factory()->create(['email' => $data['email']]);
        $data['password_confirmation'] = 'berbeda';
        $this->post('/register', $data)->assertSessionHasErrors([
            'email' => 'Email sudah terdaftar.',
            'password' => 'Konfirmasi kata sandi tidak cocok.',
        ]);
        $this->assertDatabaseCount('pengguna', 1);
        $this->assertDatabaseCount('usaha', 0);
    }

    public function test_failed_inserts_roll_back_every_table(): void
    {
        $this->withoutExceptionHandling();
        foreach ([\App\Models\Usaha::class, \App\Models\AnggotaUsaha::class] as $model) {
            $model::creating(function ($record) {
                $record->kolom_tidak_ada = true;
            });
            try {
                $this->post('/register', $this->dataOwner());
                $this->fail('Insert seharusnya gagal');
            } catch (\Illuminate\Database\QueryException $exception) {
                $this->assertStringContainsString('insert into "'.(new $model)->getTable().'"', $exception->getSql());
            } finally {
                $model::flushEventListeners();
            }
            $this->assertGuest();
            foreach (['pengguna', 'usaha', 'anggota_usaha'] as $table) {
                $this->assertDatabaseCount($table, 0);
            }
        }
    }
}
