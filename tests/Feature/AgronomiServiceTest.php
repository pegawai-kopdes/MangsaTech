<?php

namespace Tests\Feature;

use App\Models\CatatanCuaca;
use App\Models\KebutuhanTanaman;
use App\Models\Lahan;
use App\Services\AgronomyRuleService;
use App\Services\PranataMangsaService;
use DateTimeImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgronomiServiceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_periode_inklusif_dan_wilayah(): void
    {
        $kalender = app(PranataMangsaService::class);
        foreach ([
            '2025-12-21' => 'Kanem', '2025-12-22' => 'Kapitu',
            '2026-01-01' => 'Kapitu', '2026-02-02' => 'Kapitu',
            '2026-02-03' => 'Kawolu', '2024-02-29' => 'Kawolu',
            '2026-03-01' => 'Kasanga', '2026-06-21' => 'Saddha', '2026-06-22' => 'Kasa',
        ] as $tanggal => $nama) {
            $this->assertSame($nama, $kalender->aktif('Jawa', new DateTimeImmutable($tanggal))?->nama_mangsa);
        }
        $this->travelTo(now('UTC')->setDate(2026, 6, 21)->setTime(18, 0));
        $this->assertSame('Kasa', $kalender->aktif('Jawa')->nama_mangsa);
        $this->assertNull($kalender->aktif('Bali'));
    }

    public function test_ph_dan_kategori_dengan_rentang_kelembapan_simulasi(): void
    {
        $aturan = app(AgronomyRuleService::class);
        $profil = KebutuhanTanaman::sole();
        $cuaca = new CatatanCuaca(['suhu' => 27, 'curah_hujan' => 0]);
        $lahan = new Lahan(['jenis_tanah' => 'Liat', 'sumber_air' => 'Irigasi', 'kelembapan_tanah' => 48]);
        $uji = fn () => $aturan->evaluasi($lahan, $profil, $cuaca, ['min' => 40, 'max' => 60]);

        foreach ([5.5, 7.0] as $ph) {
            $lahan->ph_tanah = $ph;
            $this->assertSame('Sesuai', $uji()['kategori']);
            $this->assertStringContainsString('5.50–7.00', $uji()['faktor_pendukung'][0]);
        }
        foreach ([5.49, 7.01] as $ph) {
            $lahan->ph_tanah = $ph;
            $this->assertSame('Kurang Sesuai', $uji()['kategori']);
            $this->assertStringContainsString('pH tanah', $uji()['faktor_pembatas'][0]);
        }
        $lahan->kelembapan_tanah = 30;
        $this->assertSame('Tidak Sesuai', $uji()['kategori']);
        $lahan->jenis_tanah = 'Pasir';
        $lahan->sumber_air = 'Tadah hujan';
        $cuaca->suhu = 32;
        $this->assertCount(6, $uji()['faktor_pembatas']);
    }

    public function test_data_kosong_tidak_dihitung_sebagai_ketidakcocokan(): void
    {
        $hasil = app(AgronomyRuleService::class)->evaluasi(new Lahan, KebutuhanTanaman::sole());
        $this->assertSame('Kurang Sesuai', $hasil['kategori']);
        $this->assertCount(6, $hasil['faktor_pembatas']);
        $this->assertSame([], $hasil['faktor_pendukung']);
    }

    public function test_waktu_tanam_membedakan_hujan_nol_dan_prakiraan_kosong(): void
    {
        $aturan = app(AgronomyRuleService::class);
        $kalender = app(PranataMangsaService::class);
        $kapitu = $kalender->aktif('Jawa', new DateTimeImmutable('2026-12-30'));
        $karo = $kalender->aktif('Jawa', new DateTimeImmutable('2026-08-10'));
        $this->assertStringContainsString('drainase', $aturan->evaluasiWaktuTanam($kapitu, 2)['pertimbangan']);
        $this->assertStringContainsString('terbatas', $aturan->evaluasiWaktuTanam($karo, 0)['pertimbangan']);
        $this->assertStringContainsString('belum lengkap', $aturan->evaluasiWaktuTanam($karo, null)['pertimbangan']);
    }
}
