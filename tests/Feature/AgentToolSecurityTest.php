<?php

namespace Tests\Feature;

use App\Models\AsetBenih;
use App\Models\CatatanCuaca;
use App\Models\EksekusiAgen;
use App\Models\KebutuhanTanaman;
use App\Models\Lahan;
use App\Models\ReferensiTanaman;
use App\Models\Rekomendasi;
use App\Models\Usaha;
use App\Models\User;
use App\Services\Agent\AgentContext;
use App\Services\Agent\AgentToolRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AgentToolSecurityTest extends TestCase
{
    use RefreshDatabase;

    private AgentToolRegistry $registry;

    protected function setUp(): void
    {
        parent::setUp();
        $this->registry = app(AgentToolRegistry::class);
    }

    public function test_registry_defines_exact_11_tools_without_usaha_id_in_schema(): void
    {
        $definitions = $this->registry->getToolDefinitions();
        $names = array_map(fn (array $d) => $d['function']['name'], $definitions);

        $expected = [
            'ambil_data_lahan',
            'ambil_aset_benih',
            'ambil_data_tanaman',
            'ambil_data_cuaca_bmkg',
            'ambil_data_pranata_mangsa',
            'analisis_kesesuaian_tanaman',
            'analisis_waktu_budidaya',
            'cari_tanaman_alternatif',
            'simpan_rekomendasi',
            'buat_rencana_budidaya',
            'buat_jadwal_kegiatan',
        ];

        $this->assertSame($expected, $names);
        $this->assertCount(11, $definitions);

        foreach ($definitions as $def) {
            $props = (array) $def['function']['parameters']['properties'];
            $this->assertArrayNotHasKey('usaha_id', $props, "Tool {$def['function']['name']} tidak boleh mengekspos usaha_id.");
            $this->assertArrayNotHasKey('pengguna_id', $props);
            $this->assertArrayNotHasKey('eksekusi_agen_id', $props);
            $this->assertFalse($def['function']['parameters']['additionalProperties']);
        }
    }

    public function test_injected_usaha_id_is_ignored_and_cross_tenant_data_is_isolated(): void
    {
        [$ctxA, $lahanA, $lahanB] = $this->seedTwoTenants();

        // Percobaan menyisipkan usaha_id Usaha B lewat argumen tool.
        $listResult = $this->registry->execute('ambil_data_lahan', [
            'usaha_id' => $lahanB->usaha_id,
        ], $ctxA);

        $this->assertSame('berhasil', $listResult['status']);
        $this->assertContains('usaha_id', $listResult['ignored_keys']);
        $this->assertSame([$lahanA->id], array_column($listResult['output']['data'], 'id'));

        // Percobaan membaca lahan milik Usaha B secara langsung.
        $directResult = $this->registry->execute('ambil_data_lahan', [
            'lahan_id' => $lahanB->id,
            'usaha_id' => $lahanB->usaha_id,
        ], $ctxA);

        $this->assertSame('ditolak', $directResult['status']);

        // Percobaan membaca catatan_cuaca milik lahan Usaha B.
        $cuacaResult = $this->registry->execute('ambil_data_cuaca_bmkg', [
            'lahan_id' => $lahanB->id,
            'usaha_id' => $lahanB->usaha_id,
        ], $ctxA);

        $this->assertSame('ditolak', $cuacaResult['status']);
    }

    public function test_unknown_tool_is_rejected(): void
    {
        [$ctxA] = $this->seedTwoTenants();

        $result = $this->registry->execute('run_raw_sql', [
            'query' => 'SELECT * FROM pengguna',
        ], $ctxA);

        $this->assertSame('ditolak', $result['status']);
        $this->assertFalse($result['output']['ok']);
    }

    public function test_simpan_rekomendasi_forces_menunggu_persetujuan_and_plan_requires_approval(): void
    {
        [$ctxA, $lahanA] = $this->seedTwoTenants();
        $tanaman = $this->createCropWithAgronomy('Padi', 5.5, 6.5);

        // AI mencoba memaksa status = 'disetujui' saat menyimpan rekomendasi.
        $saveResult = $this->registry->execute('simpan_rekomendasi', [
            'lahan_id' => $lahanA->id,
            'tanaman_id' => $tanaman->id,
            'status_kesesuaian' => 'Sesuai',
            'status' => 'disetujui',
            'keterbatasan' => 'Data cuaca hanya observasi terakhir.',
            'bukti_sumber' => [
                [
                    'jenis_sumber' => 'agronomi',
                    'nama_sumber' => 'Referensi Uji',
                    'versi_sumber' => '1.0',
                ],
            ],
        ], $ctxA);

        $this->assertSame('berhasil', $saveResult['status']);
        $this->assertContains('status', $saveResult['ignored_keys']);

        $rekomendasi = Rekomendasi::query()->findOrFail($saveResult['output']['rekomendasi_id']);
        $this->assertSame('menunggu_persetujuan', $rekomendasi->status);
        $this->assertSame($ctxA->usahaId, $rekomendasi->usaha_id);
        $this->assertDatabaseHas('bukti_rekomendasi', [
            'rekomendasi_id' => $rekomendasi->id,
            'jenis_sumber' => 'agronomi',
        ]);

        // Pembuatan rencana sebelum disetujui wajib DITOLAK (MT-11 / AC-12).
        $blockedPlan = $this->registry->execute('buat_rencana_budidaya', [
            'rekomendasi_id' => $rekomendasi->id,
            'nama_rencana' => 'Rencana Padi Musim Ini',
            'tanggal_mulai' => now()->toDateString(),
        ], $ctxA);

        $this->assertSame('ditolak', $blockedPlan['status']);
        $this->assertDatabaseCount('rencana_budidaya', 0);

        // Setelah Owner menyetujui, rencana dan jadwal boleh dibuat.
        $rekomendasi->update(['status' => 'disetujui']);

        $approvedPlan = $this->registry->execute('buat_rencana_budidaya', [
            'rekomendasi_id' => $rekomendasi->id,
            'nama_rencana' => 'Rencana Padi Musim Ini',
            'tanggal_mulai' => now()->toDateString(),
        ], $ctxA);

        $this->assertSame('berhasil', $approvedPlan['status']);
        $this->assertDatabaseCount('rencana_budidaya', 1);

        $scheduleResult = $this->registry->execute('buat_jadwal_kegiatan', [
            'rencana_id' => $approvedPlan['output']['rencana_id'],
            'kegiatan' => [
                [
                    'nama_kegiatan' => 'Pengolahan Lahan',
                    'tanggal_mulai' => now()->toDateString(),
                    'tanggal_selesai' => now()->addDays(3)->toDateString(),
                ],
            ],
        ], $ctxA);

        $this->assertSame('berhasil', $scheduleResult['status']);
        $this->assertDatabaseCount('jadwal_budidaya', 1);
    }

    public function test_cari_tanaman_alternatif_only_returns_valid_seed_stock_with_agronomy(): void
    {
        [$ctxA, $lahanA] = $this->seedTwoTenants();
        $lahanA->update(['ph_tanah' => 6.0, 'jenis_tanah' => 'lempung', 'sumber_air' => 'irigasi']);

        $padi = $this->createCropWithAgronomy('Padi', 5.5, 6.5);
        $jagung = $this->createCropWithAgronomy('Jagung', 5.5, 7.0);
        $kedelaiTanpaAgronomi = ReferensiTanaman::query()->create([
            'nama_tanaman' => 'Kedelai',
            'nama_sumber' => 'Sumber Uji',
            'versi_sumber' => '1.0',
            'aktif' => true,
        ]);
        $kacangHabis = $this->createCropWithAgronomy('Kacang Tanah', 5.5, 6.5);

        // Jagung: stok > 0, belum kedaluwarsa, agronomi lengkap => HARUS muncul.
        AsetBenih::query()->create([
            'usaha_id' => $ctxA->usahaId,
            'tanaman_id' => $jagung->id,
            'nama_benih' => 'Benih Jagung Hibrida',
            'jumlah_stok' => 15,
            'satuan' => 'kg',
            'tanggal_kedaluwarsa' => now()->addMonths(6)->toDateString(),
        ]);

        // Kedelai: stok > 0 tetapi TANPA data agronomi => TIDAK boleh muncul.
        AsetBenih::query()->create([
            'usaha_id' => $ctxA->usahaId,
            'tanaman_id' => $kedelaiTanpaAgronomi->id,
            'nama_benih' => 'Benih Kedelai',
            'jumlah_stok' => 20,
            'satuan' => 'kg',
        ]);

        // Kacang: agronomi lengkap tetapi stok 0 => TIDAK boleh muncul.
        AsetBenih::query()->create([
            'usaha_id' => $ctxA->usahaId,
            'tanaman_id' => $kacangHabis->id,
            'nama_benih' => 'Benih Kacang',
            'jumlah_stok' => 0,
            'satuan' => 'kg',
        ]);

        $res = $this->registry->execute('cari_tanaman_alternatif', [
            'lahan_id' => $lahanA->id,
            'tanaman_id_dikecualikan' => $padi->id,
        ], $ctxA);

        $this->assertSame('berhasil', $res['status']);
        $this->assertSame(1, $res['output']['jumlah_alternatif']);
        $this->assertSame('Jagung', $res['output']['alternatif'][0]['nama_tanaman']);
    }

    public function test_agent_services_contain_no_raw_sql_calls(): void
    {
        $forbiddenPatterns = [
            'DB::raw(',
            'DB::select(',
            'DB::statement(',
            'DB::unprepared(',
            '->whereRaw(',
            '->orWhereRaw(',
            '->orderByRaw(',
        ];

        $files = File::allFiles(app_path('Services/Agent'));

        foreach ($files as $file) {
            $contents = $file->getContents();

            foreach ($forbiddenPatterns as $pattern) {
                $this->assertStringNotContainsString(
                    $pattern,
                    $contents,
                    "Ditemukan pola SQL mentah terlarang '{$pattern}' di {$file->getFilename()}"
                );
            }
        }
    }

    /**
     * @return array{0: AgentContext, 1: Lahan, 2: Lahan}
     */
    private function seedTwoTenants(): array
    {
        $userA = User::query()->create([
            'nama' => 'Owner A',
            'email' => 'owner-a@test.local',
            'kata_sandi' => 'password123',
            'status' => 'aktif',
        ]);
        $userB = User::query()->create([
            'nama' => 'Owner B',
            'email' => 'owner-b@test.local',
            'kata_sandi' => 'password123',
            'status' => 'aktif',
        ]);

        $usahaA = Usaha::query()->create([
            'pemilik_id' => $userA->id,
            'nama_usaha' => 'Usaha Tani A',
        ]);
        $usahaB = Usaha::query()->create([
            'pemilik_id' => $userB->id,
            'nama_usaha' => 'Usaha Tani B',
        ]);

        $lahanA = Lahan::query()->create([
            'usaha_id' => $usahaA->id,
            'nama_lahan' => 'Lahan A',
            'luas_lahan' => 2.5,
            'jenis_tanah' => 'lempung',
            'ph_tanah' => 6.0,
            'sumber_air' => 'irigasi',
        ]);
        $lahanB = Lahan::query()->create([
            'usaha_id' => $usahaB->id,
            'nama_lahan' => 'Lahan B Rahasia',
            'luas_lahan' => 5.0,
            'jenis_tanah' => 'aluvial',
            'ph_tanah' => 6.2,
            'sumber_air' => 'sungai',
        ]);

        CatatanCuaca::query()->create([
            'lahan_id' => $lahanB->id,
            'nama_sumber' => 'BMKG',
            'jenis_data' => 'observasi',
            'suhu' => 28,
            'diambil_pada' => now(),
        ]);

        $eksekusi = EksekusiAgen::query()->create([
            'usaha_id' => $usahaA->id,
            'pengguna_id' => $userA->id,
            'teks_permintaan' => 'Uji keamanan',
            'status' => 'berjalan',
            'dimulai_pada' => now(),
        ]);

        return [new AgentContext($usahaA->id, $userA->id, $eksekusi->id), $lahanA, $lahanB];
    }

    private function createCropWithAgronomy(string $name, float $phMin, float $phMax): ReferensiTanaman
    {
        $tanaman = ReferensiTanaman::query()->create([
            'nama_tanaman' => $name,
            'nama_sumber' => 'Kementan Uji',
            'versi_sumber' => '1.0',
            'aktif' => true,
        ]);

        KebutuhanTanaman::query()->create([
            'tanaman_id' => $tanaman->id,
            'ph_minimum' => $phMin,
            'ph_maksimum' => $phMax,
            'kebutuhan_tanah' => 'lempung berpasir atau aluvial',
            'kebutuhan_air' => 'irigasi cukup',
            'suhu_minimum' => 20,
            'suhu_maksimum' => 33,
            'lama_tumbuh_hari' => 110,
            'nama_sumber' => 'Balitbangtan Uji',
            'versi_sumber' => '1.0',
        ]);

        return $tanaman;
    }
}
