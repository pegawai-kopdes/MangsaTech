<?php

namespace Tests\Feature;

use App\Models\Lahan;
use App\Models\Rekomendasi;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DataPertanianTest extends TestCase
{
    use RefreshDatabase;

    private const LAHAN = ['nama_lahan' => 'Sawah', 'jenis_tanah' => 'Liat', 'luas_lahan' => 1.25];

    private function usaha(User $owner): Usaha
    {
        $usaha = $owner->usahaDimiliki()->create(['nama_usaha' => 'Kebun']);
        $usaha->anggotaUsaha()->create(['pengguna_id' => $owner->id, 'peran' => 'pemilik']);

        return $usaha;
    }

    public function test_pemilik_mengelola_lahan_dan_riwayat_tetap_terbaca(): void
    {
        $usaha = $this->usaha($owner = User::factory()->create());
        $lain = $this->usaha(User::factory()->create());
        $lain->lahan()->create(self::LAHAN);
        $this->actingAs($owner)->post('/lahan', self::LAHAN + [
            'usaha_id' => $lain->id, 'ph_tanah' => 0, 'kelembapan_tanah' => 100,
        ])->assertRedirect(route('lahan.index'));

        $lahan = Lahan::sole();
        $this->assertSame($usaha->id, $lahan->usaha_id);
        $this->get('/lahan')->assertInertia(fn (Assert $page) => $page
            ->has('daftarLahan', 1)->where('daftarLahan.0.id', $lahan->id));
        $url = '/lahan/'.$lahan->id;
        $this->patch($url, [
            'nama_lahan' => 'Sawah Timur', 'usaha_id' => $lain->id, 'ph_tanah' => 14,
            'kelembapan_tanah' => 0, 'lintang' => -7.1, 'bujur' => 110.2,
        ])->assertRedirect(route('lahan.index'));
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('lahan.nama_lahan', 'Sawah Timur')->where('lahan.usaha_id', $usaha->id));
        $this->delete($url)->assertRedirect(route('lahan.index'));
        $this->assertSoftDeleted($lahan);
        $this->get($url)->assertNotFound();
        $this->get('/lahan')->assertInertia(fn (Assert $page) => $page->has('daftarLahan', 0));
        $riwayat = new Rekomendasi(['lahan_id' => $lahan->id]);
        $this->assertTrue($riwayat->lahan->trashed());
    }

    public function test_validasi_lahan(): void
    {
        $usaha = $this->usaha($owner = User::factory()->create());
        $this->actingAs($owner)->post('/lahan', self::LAHAN + ['ph_tanah' => 15])
            ->assertSessionHasErrors(['ph_tanah' => 'pH tanah harus antara 0 dan 14.']);
        $this->post('/lahan', [
            'luas_lahan' => 0, 'kelembapan_tanah' => 101, 'lintang' => -91, 'bujur' => 181,
        ])->assertSessionHasErrors(['nama_lahan', 'jenis_tanah', 'luas_lahan', 'kelembapan_tanah', 'lintang', 'bujur']);
        $this->assertDatabaseCount('lahan', 0);
        $lahan = $usaha->lahan()->create(self::LAHAN);
        $this->patch('/lahan/'.$lahan->id, ['ph_tanah' => -1])->assertSessionHasErrors('ph_tanah');
        $this->assertNull($lahan->refresh()->ph_tanah);
    }

    public function test_pekerja_ditolak_pada_semua_route(): void
    {
        $usaha = $this->usaha(User::factory()->create());
        $worker = User::factory()->create();
        $usaha->anggotaUsaha()->create(['pengguna_id' => $worker->id, 'peran' => 'pekerja']);
        $this->actingAs($worker);
        foreach (['/lahan', '/usaha'] as $url) {
            $this->get($url)->assertForbidden();
            $this->post($url)->assertForbidden();
            $this->put($url.'/999')->assertForbidden();
            $this->patch($url.'/999')->assertForbidden();
            $this->delete($url.'/999')->assertForbidden();
        }
        $this->get('/lahan/999')->assertForbidden();
    }

    public function test_tamu_dan_pemilik_lain_tidak_bisa_mengakses_data(): void
    {
        $this->get('/lahan')->assertRedirect(route('login'));
        $this->get('/usaha')->assertRedirect(route('login'));
        $this->usaha($owner = User::factory()->create());
        $lain = $this->usaha(User::factory()->create());
        $lahan = $lain->lahan()->create(self::LAHAN);
        $this->actingAs($owner)->get('/lahan/'.$lahan->id)->assertNotFound();
        $this->put('/lahan/'.$lahan->id, self::LAHAN)->assertNotFound();
        $this->delete('/lahan/'.$lahan->id)->assertNotFound();
        $this->patch('/usaha/'.$lain->id, ['nama_usaha' => 'X'])->assertNotFound();
        $this->delete('/usaha/'.$lain->id)->assertNotFound();
    }

    public function test_profil_usaha_dan_pengarsipan(): void
    {
        $usaha = $this->usaha($owner = User::factory()->create());
        $this->actingAs($owner)->patch('/usaha/'.$usaha->id, [
            'nama_usaha' => 'Baru', 'pemilik_id' => 999,
        ])->assertRedirect(route('usaha.index'));
        $this->get('/usaha')->assertInertia(fn (Assert $page) => $page
            ->where('usaha.nama_usaha', 'Baru')->where('usaha.pemilik_id', $owner->id));
        $this->post('/usaha', ['nama_usaha' => 'Kedua', 'pemilik_id' => 999])
            ->assertRedirect(route('usaha.index'));
        $this->assertDatabaseHas('usaha', ['nama_usaha' => 'Kedua', 'pemilik_id' => $owner->id]);
        $this->get('/usaha')->assertInertia(fn (Assert $page) => $page->where('usaha.nama_usaha', 'Kedua'));
        $kedua = Usaha::sole();
        $this->delete('/usaha/'.$usaha->id)->assertNotFound();
        $this->delete('/usaha/'.$kedua->id)->assertRedirect(route('usaha.index'));
        $this->assertSoftDeleted($kedua);
        $this->assertSame($usaha->id, Usaha::sole()->id);
        $this->delete('/usaha/'.$usaha->id)->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertNull($owner->keanggotaanAktif());
    }
}
