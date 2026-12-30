<?php

namespace Tests\Feature;

use App\Models\AsetBenih;
use App\Models\ReferensiTanaman;
use App\Models\Usaha;
use App\Models\User;
use Database\Seeders\TanamanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AsetBenihTest extends TestCase
{
    use RefreshDatabase;

    private Usaha $usaha;
    private ReferensiTanaman $padi;
    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(TanamanSeeder::class);
        $this->padi = ReferensiTanaman::where('nama_tanaman', 'Padi')->firstOrFail();
        ReferensiTanaman::whereKeyNot($this->padi->id)->update(['aktif' => false]);
        $this->data = ['tanaman_id' => $this->padi->id, 'jumlah_stok' => 0, 'satuan' => 'kg'];
        $owner = User::factory()->create();
        $this->usaha = $owner->usahaDimiliki()->create(['nama_usaha' => 'Kebun']);
        $this->usaha->anggotaUsaha()->create(['pengguna_id' => $owner->id, 'peran' => 'pemilik']);
        $this->actingAs($owner);
    }

    public function test_pemilik_mengelola_stok_hanya_dalam_usaha_aktif(): void
    {
        $lain = User::factory()->create()->usahaDimiliki()->create(['nama_usaha' => 'Lain']);
        $asing = $lain->asetBenih()->create($this->data + ['nama_benih' => 'Padi']);
        $this->post('/aset-benih', $this->data + [
            'usaha_id' => $lain->id, 'nama_benih' => 'Salah', 'varietas' => 'Inpari',
            'kondisi' => 'Baik', 'tanggal_kedaluwarsa' => '2028-02-29',
        ])->assertRedirect(route('aset-benih.index'));
        $aset = AsetBenih::sole();
        $this->assertSame($this->usaha->id, $aset->usaha_id);
        $this->assertSame('0.00', $aset->jumlah_stok);
        $this->get('/aset-benih')->assertInertia(fn (Assert $page) => $page
            ->has('daftarAsetBenih', 1)->where('daftarAsetBenih.0.id', $aset->id)
            ->where('daftarAsetBenih.0.tanggal_kedaluwarsa', '2028-02-29'));
        $url = '/aset-benih/'.$aset->id;
        $this->patch($url, ['usaha_id' => $lain->id, 'jumlah_stok' => 2.75])
            ->assertRedirect(route('aset-benih.index'));
        $this->get($url)->assertInertia(fn (Assert $page) => $page
            ->where('asetBenih.usaha_id', $this->usaha->id)
            ->where('asetBenih.nama_benih', 'Padi')->where('asetBenih.jumlah_stok', '2.75')
            ->where('asetBenih.referensi_tanaman.id', $this->padi->id));
        $urlAsing = '/aset-benih/'.$asing->id;
        $this->get($urlAsing)->assertNotFound();
        $this->put($urlAsing, $this->data)->assertNotFound();
        $this->delete($urlAsing)->assertNotFound();
        $this->delete($url)->assertRedirect(route('aset-benih.index'));
        $this->assertModelMissing($aset);
        $this->assertModelExists($asing);
    }

    public function test_stok_negatif_dan_tanggal_tidak_valid_ditolak(): void
    {
        $invalid = ['jumlah_stok' => -0.01, 'tanggal_kedaluwarsa' => '2027-02-29'];
        $this->post('/aset-benih', $invalid + $this->data)
            ->assertSessionHasErrors(['jumlah_stok', 'tanggal_kedaluwarsa']);
        $this->assertDatabaseCount('aset_benih', 0);
        $this->post('/aset-benih', $this->data)->assertSessionHasNoErrors();
        $aset = AsetBenih::sole();
        $this->patch('/aset-benih/'.$aset->id, $invalid)
            ->assertSessionHasErrors(['jumlah_stok', 'tanggal_kedaluwarsa']);
        $this->assertSame('0.00', $aset->refresh()->jumlah_stok);
        $this->assertNull($aset->tanggal_kedaluwarsa);
    }

    public function test_dropdown_dan_validasi_memakai_referensi_aktif_dengan_data_agronomi(): void
    {
        $kosong = $this->padi->replicate();
        $kosong->nama_tanaman = 'Tanpa profil';
        $kosong->save();
        $this->get('/aset-benih')->assertInertia(fn (Assert $page) => $page
            ->where('referensi_tanaman.0.id', $this->padi->id)
            ->where('referensi_tanaman.0.nama_tanaman', 'Padi')
            ->where('referensi_tanaman.0.nama_varietas', $this->padi->nama_varietas)
            ->missing('referensi_tanaman.1'));
        $this->padi->update(['aktif' => false]);
        $this->get('/aset-benih')->assertInertia(fn (Assert $page) => $page->has('referensi_tanaman', 0));
        foreach ([$kosong->id, $this->padi->id, 99999] as $id) {
            $this->post('/aset-benih', ['tanaman_id' => $id] + $this->data)
                ->assertSessionHasErrors('tanaman_id');
        }
        $this->assertDatabaseCount('aset_benih', 0);
    }

    public function test_pekerja_tidak_dapat_mengakses_aset_benih(): void
    {
        $worker = User::factory()->create();
        $this->usaha->anggotaUsaha()->create(['pengguna_id' => $worker->id, 'peran' => 'pekerja']);
        $this->actingAs($worker);
        $this->get('/aset-benih')->assertForbidden();
        $this->post('/aset-benih', $this->data)->assertForbidden();
        $this->get('/aset-benih/1')->assertForbidden();
        $this->patch('/aset-benih/1')->assertForbidden();
        $this->delete('/aset-benih/1')->assertForbidden();
    }
}
