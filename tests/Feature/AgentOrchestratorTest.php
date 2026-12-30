<?php

namespace Tests\Feature;

use App\Models\AsetBenih;
use App\Models\KebutuhanTanaman;
use App\Models\Lahan;
use App\Models\PemanggilanAlatAgen;
use App\Models\ReferensiTanaman;
use App\Models\Usaha;
use App\Models\User;
use App\Services\Agent\AgentOrchestratorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AgentOrchestratorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.llm.provider' => 'openai',
            'services.llm.api_key' => 'test-secret-key',
            'services.llm.model' => 'gpt-4o-mini',
            'services.llm.max_iterations' => 8,
            'services.llm.max_retries' => 0,
        ]);
    }

    public function test_orchestrator_enforces_alternative_search_when_tidak_sesuai_and_logs_execution(): void
    {
        [$user, $usaha, $lahan, $padi] = $this->seedScenario();

        // Lahan sangat asam (pH 4.2) agar Padi (pH 5.5-6.5) menghasilkan "Tidak Sesuai".
        $lahan->update(['ph_tanah' => 4.2]);

        // Tambah alternatif yang cocok dengan lahan asam + punya stok & data agronomi.
        $ubi = ReferensiTanaman::query()->create([
            'nama_tanaman' => 'Ubi Kayu',
            'nama_sumber' => 'Referensi Uji',
            'versi_sumber' => '1.0',
            'aktif' => true,
        ]);
        KebutuhanTanaman::query()->create([
            'tanaman_id' => $ubi->id,
            'ph_minimum' => 4.0,
            'ph_maksimum' => 5.5,
            'kebutuhan_tanah' => 'lempung',
            'kebutuhan_air' => 'sedang',
            'suhu_minimum' => 20,
            'suhu_maksimum' => 35,
            'lama_tumbuh_hari' => 240,
            'nama_sumber' => 'Balitbangtan Uji',
            'versi_sumber' => '1.0',
        ]);
        AsetBenih::query()->create([
            'usaha_id' => $usaha->id,
            'tanaman_id' => $ubi->id,
            'nama_benih' => 'Stek Ubi Kayu',
            'jumlah_stok' => 50,
            'satuan' => 'batang',
        ]);

        Http::fakeSequence()
            // Iterasi 1: jalankan analisis_kesesuaian_tanaman -> Tidak Sesuai
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [[
                            'id' => 'call_1',
                            'type' => 'function',
                            'function' => [
                                'name' => 'analisis_kesesuaian_tanaman',
                                'arguments' => json_encode(['lahan_id' => $lahan->id, 'tanaman_id' => $padi->id]),
                            ],
                        ]],
                    ],
                ]],
            ])
            // Iterasi 2: LLM mencoba langsung simpan_rekomendasi TANPA cari_tanaman_alternatif -> WAJIB ditolak guardrail!
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [[
                            'id' => 'call_2',
                            'type' => 'function',
                            'function' => [
                                'name' => 'simpan_rekomendasi',
                                'arguments' => json_encode([
                                    'lahan_id' => $lahan->id,
                                    'tanaman_id' => $padi->id,
                                    'status_kesesuaian' => 'Tidak Sesuai',
                                    'keterbatasan' => 'Data cuaca belum tersedia.',
                                ]),
                            ],
                        ]],
                    ],
                ]],
            ])
            // Iterasi 3: LLM patuh memanggil cari_tanaman_alternatif
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [[
                            'id' => 'call_3',
                            'type' => 'function',
                            'function' => [
                                'name' => 'cari_tanaman_alternatif',
                                'arguments' => json_encode([
                                    'lahan_id' => $lahan->id,
                                    'tanaman_id_dikecualikan' => $padi->id,
                                ]),
                            ],
                        ]],
                    ],
                ]],
            ])
            // Iterasi 4: sekarang simpan_rekomendasi berhasil
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => null,
                        'tool_calls' => [[
                            'id' => 'call_4',
                            'type' => 'function',
                            'function' => [
                                'name' => 'simpan_rekomendasi',
                                'arguments' => json_encode([
                                    'lahan_id' => $lahan->id,
                                    'tanaman_id' => $padi->id,
                                    'status_kesesuaian' => 'Tidak Sesuai',
                                    'alternatif' => [['tanaman_id' => $ubi->id, 'nama_tanaman' => 'Ubi Kayu']],
                                    'keterbatasan' => 'Data cuaca belum tersedia.',
                                ]),
                            ],
                        ]],
                    ],
                ]],
            ])
            // Iterasi 5: jawaban akhir
            ->push([
                'choices' => [[
                    'message' => [
                        'role' => 'assistant',
                        'content' => 'Padi tidak sesuai pada pH 4.2. Alternatif tersedia: Ubi Kayu berdasarkan stok benih dan data agronomi.',
                    ],
                ]],
            ]);

        $orchestrator = app(AgentOrchestratorService::class);
        $eksekusi = $orchestrator->jalankanAnalisis($usaha->id, $user->id, $lahan->id, $padi->id);

        $this->assertSame('selesai', $eksekusi->status);
        $this->assertTrue($eksekusi->hasil_akhir['status_tidak_sesuai_terdeteksi']);
        $this->assertTrue($eksekusi->hasil_akhir['cari_alternatif_dijalankan']);
        $this->assertNotNull($eksekusi->hasil_akhir['rekomendasi_id']);

        // Pastikan 1 baris di eksekusi_agen dan 4 baris log di pemanggilan_alat_agen.
        $this->assertDatabaseCount('eksekusi_agen', 1);
        $this->assertDatabaseCount('pemanggilan_alat_agen', 4);

        // Pastikan guardrail benar-benar menolak percobaan bypass simpan_rekomendasi.
        $guardLog = PemanggilanAlatAgen::query()
            ->where('eksekusi_id', $eksekusi->id)
            ->where('nama_alat', 'simpan_rekomendasi')
            ->where('status', 'ditolak')
            ->first();

        $this->assertNotNull($guardLog);
        $this->assertDatabaseHas('rekomendasi', [
            'id' => $eksekusi->hasil_akhir['rekomendasi_id'],
            'status' => 'menunggu_persetujuan',
        ]);
    }

    public function test_orchestrator_marks_execution_failed_when_llm_api_errors(): void
    {
        [$user, $usaha, $lahan, $padi] = $this->seedScenario();

        Http::fake([
            'api.openai.com/*' => Http::response([
                'error' => ['message' => 'Invalid API key test-secret-key'],
            ], 401),
        ]);

        $orchestrator = app(AgentOrchestratorService::class);
        $eksekusi = $orchestrator->jalankanAnalisis($usaha->id, $user->id, $lahan->id, $padi->id);

        $this->assertSame('gagal', $eksekusi->status);
        $this->assertNotNull($eksekusi->selesai_pada);
        $this->assertStringNotContainsString('test-secret-key', (string) $eksekusi->pesan_error);
        $this->assertStringContainsString('[REDACTED]', (string) $eksekusi->pesan_error);
        $this->assertDatabaseCount('rekomendasi', 0);
    }

    /**
     * @return array{0: User, 1: Usaha, 2: Lahan, 3: ReferensiTanaman}
     */
    private function seedScenario(): array
    {
        $user = User::query()->create([
            'nama' => 'Owner Uji',
            'email' => 'owner-uji@test.local',
            'kata_sandi' => 'password123',
            'status' => 'aktif',
        ]);
        $usaha = Usaha::query()->create([
            'pemilik_id' => $user->id,
            'nama_usaha' => 'Usaha Uji',
        ]);
        $lahan = Lahan::query()->create([
            'usaha_id' => $usaha->id,
            'nama_lahan' => 'Lahan Uji',
            'luas_lahan' => 1.5,
            'jenis_tanah' => 'lempung',
            'ph_tanah' => 6.0,
            'sumber_air' => 'irigasi',
        ]);
        $padi = ReferensiTanaman::query()->create([
            'nama_tanaman' => 'Padi',
            'nama_sumber' => 'Kementan Uji',
            'versi_sumber' => '1.0',
            'aktif' => true,
        ]);
        KebutuhanTanaman::query()->create([
            'tanaman_id' => $padi->id,
            'ph_minimum' => 5.5,
            'ph_maksimum' => 6.5,
            'kebutuhan_tanah' => 'lempung',
            'kebutuhan_air' => 'irigasi cukup',
            'suhu_minimum' => 22,
            'suhu_maksimum' => 32,
            'lama_tumbuh_hari' => 115,
            'nama_sumber' => 'Balitbangtan Uji',
            'versi_sumber' => '1.0',
        ]);

        return [$user, $usaha, $lahan, $padi];
    }
}
