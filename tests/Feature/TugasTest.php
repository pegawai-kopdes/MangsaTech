<?php

namespace Tests\Feature;

use App\Models\EksekusiAgen;
use App\Models\ReferensiTanaman;
use App\Models\Rekomendasi;
use App\Models\RencanaBudidaya;
use App\Models\Tugas;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Notifications\Channels\MailChannel;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\WorkerOptions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class TugasTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $worker;

    private User $lain;

    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create();
        $this->worker = User::factory()->create();
        $this->lain = User::factory()->create();
        $rencana = $this->rencana($this->owner);
        foreach ([$this->worker, $this->lain] as $user) {
            $user->keanggotaanUsaha()->create(['usaha_id' => $rencana->usaha_id, 'peran' => 'pekerja']);
        }
        $this->actingAs($this->owner);
        $this->data = [
            'rencana_id' => $rencana->id, 'nama_tugas' => 'Siram cabai',
            'tanggal_mulai' => '2027-01-02', 'tenggat' => '2027-01-03',
            'ditugaskan_kepada' => $this->worker->id,
        ];
    }

    private function rencana(User $owner): RencanaBudidaya
    {
        $usaha = $owner->usahaDimiliki()->create(['nama_usaha' => 'Kebun']);
        $usaha->anggotaUsaha()->create(['pengguna_id' => $owner->id, 'peran' => 'pemilik']);
        $lahan = $usaha->lahan()->create(['nama_lahan' => 'A', 'luas_lahan' => 1, 'jenis_tanah' => 'Liat']);
        $tanaman = ReferensiTanaman::create(['nama_tanaman' => 'Cabai', 'nama_sumber' => 'Uji', 'versi_sumber' => '1']);
        $agen = EksekusiAgen::create(['usaha_id' => $usaha->id, 'pengguna_id' => $owner->id, 'teks_permintaan' => 'Uji']);
        $ids = ['usaha_id' => $usaha->id, 'lahan_id' => $lahan->id, 'tanaman_id' => $tanaman->id];
        $rekomendasi = Rekomendasi::create($ids + [
            'eksekusi_agen_id' => $agen->id, 'diminta_oleh' => $owner->id, 'status_kesesuaian' => 'sesuai',
        ]);

        return RencanaBudidaya::create($ids + [
            'rekomendasi_id' => $rekomendasi->id, 'nama_rencana' => 'Cabai', 'tanggal_mulai' => '2027-01-01',
        ]);
    }

    private function buat(): int
    {
        return $this->postJson('/tugas', $this->data + ['status' => 'selesai', 'dibuat_oleh' => $this->lain->id])
            ->assertCreated()->assertJsonPath('status', 'belum_dikerjakan')
            ->assertJsonPath('dibuat_oleh', $this->owner->id)->json('id');
    }

    public function test_notifikasi_ai_dan_tugas_sesuai_penerima(): void
    {
        EksekusiAgen::sole()->update(['status' => 'selesai']);
        $id = $this->buat();
        $this->actingAs($this->worker);
        foreach (['sedang_dikerjakan', 'selesai'] as $status) {
            $this->patchJson("/tugas/$id/status", compact('status'))->assertOk();
        }

        foreach (['analisis_ai_selesai', 'rekomendasi_menunggu', 'tugas_baru', 'tugas_selesai'] as $jenis) {
            foreach (['aplikasi', 'email'] as $kanal) {
                $this->assertDatabaseHas('notifikasi', [
                    'jenis_notifikasi' => $jenis, 'kanal' => $kanal, 'status' => 'terkirim',
                    'pengguna_id' => $jenis === 'tugas_baru' ? $this->worker->id : $this->owner->id,
                ]);
            }
        }
        $this->assertDatabaseCount('notifikasi', 8);
    }

    public function test_pengingat_harian_tanpa_sesi_tidak_ganda(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 2)->startOfDay());
        foreach ([2, 3, 4, 1, 1] as $day) {
            $this->data['tanggal_mulai'] = '2027-01-01';
            $this->data['tenggat'] = '2027-01-0'.$day;
            $id = $this->buat();
        }
        Tugas::whereKey($id)->update(['status' => 'selesai']);
        auth()->logout();
        $this->artisan('tugas:ingatkan')->assertSuccessful();
        $this->artisan('tugas:ingatkan')->assertSuccessful();
        foreach ([$this->worker, $this->owner] as $user) {
            $this->actingAs($user);
            $this->assertSame(4, $user->notifikasi()->where('jenis_notifikasi', 'tenggat_mendekat')->count());
            $this->assertSame(2, $user->notifikasi()->where('jenis_notifikasi', 'tugas_terlambat')->count());
        }
        $this->actingAs($this->lain);
        $this->assertSame(0, $this->lain->notifikasi()->count());
    }

    public function test_smtp_gagal_tidak_membatalkan_tugas_atau_menggandakan_in_app(): void
    {
        config(['queue.default' => 'database']);
        app(ChannelManager::class)->forgetDrivers();
        $this->mock(MailChannel::class)
            ->shouldReceive('send')->times(3)
            ->andThrow(new TransportException('Simulasi SMTP mati'));
        $id = $this->buat();
        $this->assertDatabaseCount('jobs', 1);
        auth()->logout();

        Event::fake([JobFailed::class]);
        foreach ([0, 31, 121] as $delay) {
            $this->travel($delay)->seconds();
            app('queue.worker')->runNextJob('database', 'default', new WorkerOptions(sleep: 0));
        }

        $this->assertDatabaseHas('tugas', ['id' => $id]);
        $this->assertDatabaseCount('jobs', 0);
        Event::assertDispatchedTimes(JobFailed::class, 1);
        $this->assertDatabaseCount('notifikasi', 4);
        foreach (['aplikasi' => 'terkirim', 'email' => 'gagal'] as $kanal => $status) {
            $this->assertDatabaseHas('notifikasi', [
                'kanal' => $kanal, 'status' => $status, 'jenis_notifikasi' => 'tugas_baru', 'referensi_id' => $id,
            ]);
        }
    }

    public function test_rollback_dan_pergantian_pekerja_tidak_mengirim_ke_penerima_lama(): void
    {
        config(['queue.default' => 'database']);
        DB::beginTransaction();
        $this->buat();
        $this->assertDatabaseCount('jobs', 0);
        DB::rollBack();
        $this->assertDatabaseCount('jobs', 0);

        $id = $this->buat();
        $this->assertDatabaseCount('jobs', 1);
        Tugas::whereKey($id)->update(['ditugaskan_kepada' => $this->lain->id]);
        auth()->logout();
        app('queue.worker')->runNextJob('database', 'default', new WorkerOptions(sleep: 0));
        $this->assertDatabaseCount('jobs', 0);
        $this->assertDatabaseMissing('notifikasi', ['jenis_notifikasi' => 'tugas_baru']);
    }

    public function test_crud_pemilik(): void
    {
        $id = $this->buat();
        $this->getJson('/tugas')->assertJsonCount(1);
        $this->getJson("/tugas/$id")->assertOk();
        $this->patchJson("/tugas/$id", ['tanggal_mulai' => '2027-01-04'])->assertJsonValidationErrors('tenggat');
        $this->patchJson("/tugas/$id", ['nama_tugas' => 'Panen', 'status' => 'selesai'])
            ->assertOk()->assertJsonPath('nama_tugas', 'Panen')->assertJsonPath('status', 'belum_dikerjakan');
        $this->patchJson("/tugas/$id/status", ['status' => 'sedang_dikerjakan'])->assertForbidden();
        $this->assertDatabaseCount('riwayat_status_tugas', 0);
        $this->deleteJson("/tugas/$id")->assertNoContent();
        $this->assertDatabaseCount('tugas', 0);
    }

    public function test_pekerja_lain_ditolak(): void
    {
        $id = $this->buat();
        $item = Tugas::findOrFail($id);
        $this->actingAs($this->lain);
        $this->assertFalse($this->lain->can('view', $item));
        $this->assertFalse($this->lain->can('updateStatus', $item));
        $this->getJson('/tugas')->assertExactJson([]);
        $this->getJson("/tugas/$id")->assertNotFound();
        $this->patchJson("/tugas/$id/status", ['status' => 'sedang_dikerjakan'])->assertForbidden();
        $this->assertDatabaseHas('tugas', ['id' => $id, 'status' => 'belum_dikerjakan']);
        $this->assertDatabaseCount('riwayat_status_tugas', 0);
    }

    public function test_pekerja_hanya_bisa_mengubah_status_berurutan(): void
    {
        $id = $this->buat();
        $this->actingAs($this->worker);
        $this->getJson('/tugas')->assertJsonPath('0.id', $id);
        $this->getJson("/tugas/$id")->assertOk();
        $this->postJson('/tugas', $this->data)->assertForbidden();
        $this->patchJson("/tugas/$id", ['nama_tugas' => 'Ubah'])->assertForbidden();
        $this->deleteJson("/tugas/$id")->assertForbidden();
        $url = "/tugas/$id/status";
        $this->patchJson($url, ['status' => 'selesai'])->assertUnprocessable();
        $lama = 'belum_dikerjakan';
        foreach (['sedang_dikerjakan', 'selesai'] as $baru) {
            $this->patchJson($url, ['status' => $baru, 'ditugaskan_kepada' => $this->lain->id])
                ->assertOk()->assertJsonPath('status', $baru)->assertJsonPath('ditugaskan_kepada', $this->worker->id);
            $this->patchJson($url, ['status' => $baru])->assertUnprocessable();
            $this->assertDatabaseHas('riwayat_status_tugas', [
                'tugas_id' => $id, 'diubah_oleh' => $this->worker->id,
                'status_lama' => $lama, 'status_baru' => $baru,
            ]);
            $lama = $baru;
        }
        $this->patchJson($url, ['status' => 'sedang_dikerjakan'])->assertUnprocessable();
        $this->assertDatabaseCount('riwayat_status_tugas', 2);
    }

    public function test_pengalihan_tugas_mencabut_akses_pekerja_lama(): void
    {
        $id = $this->buat();
        $this->patchJson("/tugas/$id", ['ditugaskan_kepada' => $this->lain->id])->assertOk();
        $this->actingAs($this->worker);
        $this->patchJson("/tugas/$id/status", ['status' => 'sedang_dikerjakan'])->assertForbidden();
        $this->actingAs($this->lain);
        $this->patchJson("/tugas/$id/status", ['status' => 'sedang_dikerjakan'])->assertOk();
        $this->assertDatabaseCount('riwayat_status_tugas', 1);
    }

    public function test_event_model_mencatat_hanya_perubahan_status(): void
    {
        $item = Tugas::findOrFail($this->buat());
        $this->actingAs($this->worker);
        $item->update(['status' => 'sedang_dikerjakan']);
        $item->save();
        $riwayat = $item->riwayatStatus()->sole();
        $this->assertSame('belum_dikerjakan', $riwayat->status_lama);
        $this->assertSame('sedang_dikerjakan', $riwayat->status_baru);
        $this->assertSame($this->worker->id, $riwayat->diubah_oleh);
        $this->assertNotNull($riwayat->diubah_pada);
    }

    public function test_batas_usaha_dan_pekerja_aktif(): void
    {
        $id = $this->buat();
        $other = User::factory()->create();
        $rencana = $this->rencana($other);
        $jadwal = $rencana->jadwalBudidaya()->create(['nama_kegiatan' => 'Panen', 'tanggal_mulai' => '2027-01-02']);
        $this->patchJson("/tugas/$id", ['jadwal_id' => $jadwal->id])->assertJsonValidationErrors('jadwal_id');
        $this->worker->update(['status' => 'nonaktif']);
        $this->postJson('/tugas', ['rencana_id' => $rencana->id] + $this->data)
            ->assertJsonValidationErrors(['rencana_id', 'ditugaskan_kepada']);
        $this->postJson('/tugas', ['ditugaskan_kepada' => $this->owner->id] + $this->data)
            ->assertJsonValidationErrors('ditugaskan_kepada');
        $this->actingAs($other);
        $this->getJson("/tugas/$id")->assertNotFound();
        $this->deleteJson("/tugas/$id")->assertNotFound();
    }
}
