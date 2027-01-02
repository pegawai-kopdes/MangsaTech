<?php

namespace Tests\Feature;

use App\Models\AsetBenih;
use App\Models\EksekusiAgen;
use App\Models\Lahan;
use App\Models\ReferensiTanaman;
use App\Models\Rekomendasi;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalGateTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $worker;

    private User $ownerLain;

    private Usaha $usaha;

    private Lahan $lahan;

    private ReferensiTanaman $tanaman;

    private AsetBenih $benih;

    private Rekomendasi $rekomendasi;

    protected function setUp(): void
    {
        parent::setUp();

        // Pastikan header From tersedia pada lingkungan uji meskipun .env lokal belum sinkron.
        config([
            'mail.from.address' => 'noreply@mangsatech.test',
            'mail.from.name' => 'MANGSATECH',
        ]);

        $this->owner = User::factory()->create();
        $this->worker = User::factory()->create();
        $this->ownerLain = User::factory()->create();

        $this->usaha = $this->owner->usahaDimiliki()->create(['nama_usaha' => 'Tani Makmur']);
        $this->usaha->anggotaUsaha()->create(['pengguna_id' => $this->owner->id, 'peran' => 'pemilik']);
        $this->usaha->anggotaUsaha()->create(['pengguna_id' => $this->worker->id, 'peran' => 'pekerja']);

        $usahaLain = $this->ownerLain->usahaDimiliki()->create(['nama_usaha' => 'Usaha Lain']);
        $usahaLain->anggotaUsaha()->create(['pengguna_id' => $this->ownerLain->id, 'peran' => 'pemilik']);

        $this->lahan = $this->usaha->lahan()->create([
            'nama_lahan' => 'Lahan A',
            'luas_lahan' => 0.5,
            'satuan_luas' => 'ha',
            'jenis_tanah' => 'Lempung',
            'ph_tanah' => 6.2,
            'kelembapan_tanah' => 48,
            'sumber_air' => 'Irigasi',
        ]);

        $this->tanaman = ReferensiTanaman::create([
            'nama_tanaman' => 'Padi',
            'nama_varietas' => 'Inpari 32',
            'nama_sumber' => 'Kementan',
            'versi_sumber' => '2025',
            'aktif' => true,
        ]);

        $this->benih = AsetBenih::create([
            'usaha_id' => $this->usaha->id,
            'tanaman_id' => $this->tanaman->id,
            'nama_benih' => 'Padi',
            'varietas' => 'Inpari 32',
            'jumlah_stok' => 10,
            'satuan' => 'kg',
            'kondisi' => 'Baik',
        ]);

        $agen = EksekusiAgen::create([
            'usaha_id' => $this->usaha->id,
            'pengguna_id' => $this->owner->id,
            'teks_permintaan' => 'Analisis padi di Lahan A',
            'status' => 'selesai',
        ]);

        $this->rekomendasi = Rekomendasi::create([
            'usaha_id' => $this->usaha->id,
            'lahan_id' => $this->lahan->id,
            'tanaman_id' => $this->tanaman->id,
            'eksekusi_agen_id' => $agen->id,
            'diminta_oleh' => $this->owner->id,
            'status_kesesuaian' => 'Sesuai',
            'periode_disarankan' => 'Januari 2027',
            'keterbatasan' => 'Prakiraan 7 hari bersifat perkiraan.',
            'status' => 'menunggu_persetujuan',
        ]);
    }

    public function test_keputusan_tolak_tanpa_catatan_ditolak_validasi(): void
    {
        $this->actingAs($this->owner);

        // Tanpa field catatan sama sekali
        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'ditolak',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['catatan'])
            ->assertJsonPath('errors.catatan.0', 'Catatan wajib diisi jika rekomendasi ditolak.');

        // Catatan hanya berisi spasi kosong
        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'ditolak',
            'catatan' => '   ',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['catatan']);

        $this->assertDatabaseHas('rekomendasi', [
            'id' => $this->rekomendasi->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseCount('persetujuan_rekomendasi', 0);
        $this->assertDatabaseCount('log_audit', 0);
    }

    public function test_keputusan_tidak_valid_ditolak_validasi(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'menunggu_persetujuan',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['keputusan']);

        $this->assertDatabaseCount('persetujuan_rekomendasi', 0);
    }

    public function test_owner_dapat_menolak_dengan_catatan_dan_riwayat_tersimpan(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'ditolak',
            'catatan' => 'Kelembapan lahan masih terlalu rendah minggu ini.',
        ])
            ->assertOk()
            ->assertJsonPath('rekomendasi.status', 'ditolak')
            ->assertJsonPath('persetujuan.keputusan', 'ditolak')
            ->assertJsonPath('persetujuan.catatan', 'Kelembapan lahan masih terlalu rendah minggu ini.');

        $this->assertDatabaseHas('persetujuan_rekomendasi', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'penyetuju_id' => $this->owner->id,
            'keputusan' => 'ditolak',
            'catatan' => 'Kelembapan lahan masih terlalu rendah minggu ini.',
        ]);
        $this->assertDatabaseHas('rekomendasi', [
            'id' => $this->rekomendasi->id,
            'status' => 'ditolak',
        ]);
        $this->assertDatabaseHas('log_audit', [
            'usaha_id' => $this->usaha->id,
            'pengguna_id' => $this->owner->id,
            'aksi' => 'rekomendasi_ditolak',
            'jenis_entitas' => 'rekomendasi',
            'entitas_id' => $this->rekomendasi->id,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $this->owner->id,
            'jenis_notifikasi' => 'rekomendasi_ditolak',
            'referensi_id' => $this->rekomendasi->id,
        ]);
        $this->assertDatabaseCount('tugas', 0);
        $this->assertDatabaseCount('rencana_budidaya', 0);
    }

    public function test_owner_dapat_menyetujui_tanpa_otomatis_membuat_tugas(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
        ])
            ->assertOk()
            ->assertJsonPath('rekomendasi.status', 'disetujui')
            ->assertJsonPath('persetujuan.keputusan', 'disetujui');

        $this->assertDatabaseHas('persetujuan_rekomendasi', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'penyetuju_id' => $this->owner->id,
            'keputusan' => 'disetujui',
            'catatan' => null,
        ]);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'rekomendasi_disetujui',
            'entitas_id' => $this->rekomendasi->id,
        ]);
        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $this->owner->id,
            'jenis_notifikasi' => 'rekomendasi_disetujui',
            'referensi_id' => $this->rekomendasi->id,
        ]);
        $this->assertDatabaseCount('tugas', 0);
        $this->assertDatabaseCount('rencana_budidaya', 0);
    }

    public function test_riwayat_keputusan_append_only_dan_filter_index_bekerja(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'ditolak',
            'catatan' => 'Tunggu hujan merata.',
        ])->assertOk();

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'Kondisi air sudah membaik.',
        ])->assertOk();

        $this->assertDatabaseCount('persetujuan_rekomendasi', 2);

        $this->getJson('/rekomendasi?status=disetujui')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $this->rekomendasi->id);

        $this->getJson('/rekomendasi?status=menunggu_persetujuan')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->getJson("/rekomendasi/{$this->rekomendasi->id}")
            ->assertOk()
            ->assertJsonCount(2, 'data.persetujuan');
    }

    public function test_hard_block_rencana_ditolak_403_saat_menunggu_persetujuan_dan_saat_spoofing_status(): void
    {
        $this->actingAs($this->owner);

        // Request langsung ala Postman dengan payload lengkap + percobaan spoofing status
        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'nama_rencana' => 'Rencana Paksa',
            'tanggal_mulai' => '2027-01-05',
            'status' => 'disetujui',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Rekomendasi harus disetujui Owner terlebih dahulu');

        // Request minimal hanya berisi rekomendasi_id juga tetap ditolak 403
        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Rekomendasi harus disetujui Owner terlebih dahulu');

        $this->assertDatabaseCount('rencana_budidaya', 0);
        $this->assertDatabaseCount('jadwal_budidaya', 0);
    }

    public function test_hard_block_rencana_ditolak_403_saat_rekomendasi_berstatus_ditolak(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'ditolak',
            'catatan' => 'Belum siap tanam.',
        ])->assertOk();

        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'nama_rencana' => 'Rencana Setelah Ditolak',
            'tanggal_mulai' => '2027-01-05',
        ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Rekomendasi harus disetujui Owner terlebih dahulu');

        $this->assertDatabaseCount('rencana_budidaya', 0);
    }

    public function test_rencana_dan_jadwal_berhasil_dibuat_setelah_disetujui(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
            'catatan' => 'Lanjut susun jadwal tanam.',
        ])->assertOk();

        $response = $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'aset_benih_id' => $this->benih->id,
            'nama_rencana' => 'Padi musim tanam Januari',
            'tanggal_mulai' => '2027-01-02',
            'target_selesai' => '2027-04-30',
            'deskripsi' => 'Rencana berdasarkan rekomendasi AI yang disetujui.',
            // Percobaan spoofing field server-side
            'status' => 'selesai',
            'jadwal' => [
                [
                    'nama_kegiatan' => 'Persemaian',
                    'tanggal_mulai' => '2027-01-02',
                    'tanggal_selesai' => '2027-01-05',
                ],
                [
                    'nama_kegiatan' => 'Tanam',
                    'tanggal_mulai' => '2027-01-08',
                    'tanggal_selesai' => '2027-01-12',
                ],
                [
                    'nama_kegiatan' => 'Pemupukan',
                    'tanggal_mulai' => '2027-01-20',
                    'tanggal_selesai' => '2027-01-25',
                ],
            ],
        ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'aktif')
            ->assertJsonPath('data.lahan_id', $this->lahan->id)
            ->assertJsonPath('data.tanaman_id', $this->tanaman->id)
            ->assertJsonCount(3, 'data.jadwal_budidaya');

        $rencanaId = $response->json('data.id');

        $this->assertDatabaseHas('rencana_budidaya', [
            'id' => $rencanaId,
            'usaha_id' => $this->usaha->id,
            'rekomendasi_id' => $this->rekomendasi->id,
            'aset_benih_id' => $this->benih->id,
            'status' => 'aktif',
        ]);
        $this->assertDatabaseCount('jadwal_budidaya', 3);
        $this->assertDatabaseCount('tugas', 0);
        $this->assertDatabaseHas('log_audit', [
            'aksi' => 'rencana_budidaya_dibuat',
            'entitas_id' => $rencanaId,
        ]);
    }

    public function test_worker_dan_owner_usaha_lain_tidak_dapat_memutuskan_atau_membuat_rencana(): void
    {
        // Guest ditolak 401
        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
        ])->assertUnauthorized();

        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
        ])->assertUnauthorized();

        // Worker ditolak 403
        $this->actingAs($this->worker);
        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
        ])->assertForbidden();

        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'nama_rencana' => 'Rencana Worker',
            'tanggal_mulai' => '2027-01-05',
        ])->assertForbidden();

        // Owner usaha lain terisolasi (404 untuk endpoint keputusan, 422 exists usaha_id untuk rencana)
        $this->actingAs($this->ownerLain);
        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
        ])->assertNotFound();

        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'nama_rencana' => 'Rencana Lintas Usaha',
            'tanggal_mulai' => '2027-01-05',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['rekomendasi_id']);

        $this->assertDatabaseHas('rekomendasi', [
            'id' => $this->rekomendasi->id,
            'status' => 'menunggu_persetujuan',
        ]);
        $this->assertDatabaseCount('persetujuan_rekomendasi', 0);
        $this->assertDatabaseCount('rencana_budidaya', 0);
    }

    public function test_aset_benih_usaha_lain_ditolak_saat_membuat_rencana(): void
    {
        $this->actingAs($this->owner);

        $this->postJson("/rekomendasi/{$this->rekomendasi->id}/keputusan", [
            'keputusan' => 'disetujui',
        ])->assertOk();

        $usahaLain = $this->ownerLain->usahaDimiliki()->withoutGlobalScope('usaha')->firstOrFail();
        $benihLain = AsetBenih::create([
            'usaha_id' => $usahaLain->id,
            'tanaman_id' => $this->tanaman->id,
            'nama_benih' => 'Benih Usaha Lain',
            'jumlah_stok' => 50,
            'satuan' => 'kg',
        ]);

        $this->postJson('/rencana-budidaya', [
            'rekomendasi_id' => $this->rekomendasi->id,
            'aset_benih_id' => $benihLain->id,
            'nama_rencana' => 'Rencana Benih Lain',
            'tanggal_mulai' => '2027-01-05',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['aset_benih_id']);

        $this->assertDatabaseCount('rencana_budidaya', 0);
    }
}
