<?php

namespace Tests\Feature;

use App\Models\Lahan;
use App\Models\User;
use App\Services\WeatherService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WeatherServiceTest extends TestCase
{
    use RefreshDatabase;

    private Lahan $lahan;

    private WeatherService $service;

    private array $contoh;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $owner = User::factory()->create();
        $usaha = $owner->usahaDimiliki()->create(['nama_usaha' => 'Kebun']);
        $usaha->anggotaUsaha()->create(['pengguna_id' => $owner->id, 'peran' => 'pemilik']);
        $this->actingAs($owner);
        $this->lahan = $usaha->lahan()->create([
            'nama_lahan' => 'Sawah', 'jenis_tanah' => 'Liat', 'luas_lahan' => 1,
            'lintang' => -7.8, 'bujur' => 110.37,
        ]);
        $this->service = app(WeatherService::class);
        $this->contoh = json_decode(file_get_contents(base_path('docs/MT-07-open-meteo.json')), true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_retry_lalu_simpan_setiap_respons_valid(): void
    {
        $this->freezeSecond();
        Http::fakeSequence()->pushStatus(503)->push($this->contoh)->push($this->contoh);
        $hasil = $this->service->ambil($this->lahan);
        $this->assertSame('fresh', $hasil['status']);
        $data = $hasil['data']->refresh();
        $this->assertSame('Open-Meteo', $data->nama_sumber);
        $this->assertSame('prakiraan', $data->jenis_data);
        $this->assertSame('2026-12-30 11:45:00', $data->diprakirakan_pada->utc()->toDateTimeString());
        $this->assertEquals($this->contoh, $data->data_mentah);
        $this->assertTrue($data->diambil_pada->equalTo(now()));
        $this->assertSame(['25.60', '95.00', '0.03', '6.00'], array_values(
            $data->only(['suhu', 'kelembapan_udara', 'curah_hujan', 'kecepatan_angin'])
        ));
        $this->service->ambil($this->lahan);
        Http::assertSentCount(3);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.open-meteo.com/v1/forecast?')
            && (float) $request['latitude'] === -7.8 && (float) $request['longitude'] === 110.37);
        $this->assertSame(2, $this->lahan->catatanCuaca()->count());
    }

    public function test_koneksi_putus_memilih_waktu_terbaru_hanya_dari_lahan_ini(): void
    {
        $lain = $this->lahan->replicate();
        $lain->nama_lahan = 'Sawah lain';
        $lain->save();
        $atribut = ['nama_sumber' => 'Open-Meteo', 'jenis_data' => 'prakiraan'];
        $terakhir = $this->lahan->catatanCuaca()->create($atribut + ['diambil_pada' => now()->subHour()]);
        $this->lahan->catatanCuaca()->create($atribut + ['diambil_pada' => now()->subDay()]);
        $lain->catatanCuaca()->create($atribut + ['diambil_pada' => now()]);
        Http::fake(['*' => Http::failedConnection()]);
        $hasil = $this->service->ambil($this->lahan);
        $this->assertSame('stale', $hasil['status']);
        $this->assertSame('Data terakhir (layanan cuaca tidak tersedia)', $hasil['pesan']);
        $this->assertTrue($terakhir->is($hasil['data']));
        $this->assertDatabaseCount('catatan_cuaca', 3);
    }

    public function test_gagal_tanpa_riwayat_dan_respons_rusak_tidak_disimpan(): void
    {
        $this->contoh['current']['precipitation'] = null;
        Http::fakeSequence()->pushStatus(500)->pushStatus(500)->push('html')->push($this->contoh);
        for ($i = 0; $i < 3; $i++) {
            $hasil = $this->service->ambil($this->lahan);
            $this->assertSame('unavailable', $hasil['status']);
            $this->assertNull($hasil['data']);
        }
        Http::assertSentCount(4);
        $this->assertDatabaseCount('catatan_cuaca', 0);
    }

    public function test_koordinat_kosong_tidak_memanggil_api(): void
    {
        Http::fake();
        $this->lahan->lintang = null;
        $this->assertSame('unavailable', $this->service->ambil($this->lahan)['status']);
        Http::assertNothingSent();
    }
}
