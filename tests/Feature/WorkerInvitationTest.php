<?php

namespace Tests\Feature;

use App\Models\AnggotaUsaha;
use App\Models\UndanganPekerja;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class WorkerInvitationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Usaha $usaha;

    private const DATA = ['nama' => 'Siti', 'email' => 'siti@example.test'];

    private const PASSWORD = ['password' => 'test-password', 'password_confirmation' => 'test-password'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->owner = User::factory()->create();
        $this->usaha = $this->owner->usahaDimiliki()->create(['nama_usaha' => 'Kebun']);
        $this->usaha->anggotaUsaha()->create(['pengguna_id' => $this->owner->id, 'peran' => 'pemilik']);
    }

    private function invite(): string
    {
        $this->actingAs($this->owner)->post('/undangan', self::DATA + ['usaha_id' => 999])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $mail = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame(self::DATA['email'], $mail->getTo()[0]->getAddress());
        $this->assertSame(1, preg_match('~/undangan/[a-zA-Z0-9]{64}~', $mail->getHtmlBody(), $matches));
        $url = $matches[0];
        $token = basename($url);
        $this->assertMatchesRegularExpression('~^/undangan/[a-zA-Z0-9]{64}$~', $url);
        $invitation = UndanganPekerja::sole();
        $this->assertSame(hash('sha256', $token), $invitation->hash_token);
        $this->assertStringNotContainsString($token, serialize($invitation->getAttributes()));
        $this->assertTrue($invitation->kedaluwarsa_pada->equalTo(now()->addDays(3)));
        $this->assertSame($this->owner->id, $invitation->diundang_oleh);
        $this->assertSame($this->usaha->id, $invitation->usaha_id);
        auth()->logout();

        return $url;
    }

    public function test_activation_is_single_use_and_worker_can_login(): void
    {
        $url = $this->invite();
        $this->get($url)->assertOk()->assertSee('Siti')->assertSee('Kebun')->assertSee('Aktifkan akun');
        $this->assertStringNotContainsString(basename($url), serialize(session()->all()));
        $this->assertDatabaseCount('pengguna', 1);
        $this->post($url, self::PASSWORD + ['peran' => 'pemilik', 'usaha_id' => 999, 'email' => $this->owner->email])
            ->assertRedirect(route('login'));
        $worker = User::where('email', self::DATA['email'])->sole();
        $this->assertDatabaseHas('notifikasi', [
            'pengguna_id' => $worker->id, 'jenis_notifikasi' => 'undangan_worker', 'kanal' => 'aplikasi',
        ]);
        $this->assertSame('Siti', $worker->nama);
        $this->assertTrue(Hash::check(self::PASSWORD['password'], $worker->kata_sandi));
        $this->assertDatabaseHas('anggota_usaha', [
            'pengguna_id' => $worker->id, 'usaha_id' => $this->usaha->id, 'peran' => 'pekerja', 'status' => 'aktif',
        ]);
        $this->assertDatabaseHas('undangan_pekerja', ['status' => 'diterima', 'diterima_pada' => now()]);
        $this->get($url)->assertOk()->assertSee('sudah digunakan');
        $this->post($url)->assertOk()->assertSee('sudah digunakan');
        $this->assertDatabaseCount('pengguna', 2);
        $this->assertDatabaseCount('anggota_usaha', 2);
        $this->post('/login', ['email' => $worker->email, 'password' => self::PASSWORD['password']])
            ->assertRedirect(route('worker.dashboard'));
    }

    public function test_unknown_and_expired_links_cannot_create_users(): void
    {
        $url = $this->invite();
        $this->get($url)->assertSee('Aktifkan akun');
        $this->travel(3)->days();
        foreach ([$url => 'kedaluwarsa', '/undangan/salah' => 'tidak valid'] as $path => $message) {
            $this->get($path)->assertOk()->assertSee($message)->assertDontSee('Aktifkan akun');
            $this->post($path, self::PASSWORD)->assertOk()->assertSee($message);
        }
        $this->assertDatabaseCount('pengguna', 1);
        $this->assertDatabaseCount('anggota_usaha', 1);
    }

    public function test_only_owner_can_invite_and_email_must_be_new(): void
    {
        $this->post('/undangan', self::DATA)->assertRedirect(route('login'));
        $this->actingAs($this->owner)->post('/undangan', ['email' => $this->owner->email])
            ->assertSessionHasErrors(['email', 'nama']);
        $worker = User::factory()->create();
        $this->usaha->anggotaUsaha()->create(['pengguna_id' => $worker->id, 'peran' => 'pekerja']);
        $this->actingAs($worker)->post('/undangan', self::DATA)->assertForbidden();
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertDatabaseCount('undangan_pekerja', 0);
    }

    public function test_invalid_password_and_late_registration_leave_invitation_unused(): void
    {
        $url = $this->invite();
        $this->post($url, ['password' => 'abc'])->assertUnprocessable()->assertSee('Konfirmasi');
        $existing = User::factory()->create(self::DATA);
        $this->post($url, self::PASSWORD)->assertSee('sudah terdaftar');
        $this->assertSame($existing->kata_sandi, $existing->fresh()->kata_sandi);
        $this->assertDatabaseCount('anggota_usaha', 1);
        $this->assertDatabaseHas('undangan_pekerja', ['status' => 'menunggu', 'diterima_pada' => null]);
    }

    public function test_invitation_is_queued_and_encrypted_before_smtp_delivery(): void
    {
        config(['queue.default' => 'database']);
        $this->actingAs($this->owner)->post('/undangan', self::DATA)
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $payload = json_decode(DB::table('jobs')->sole()->payload, true);
        $this->assertSame(3, $payload['maxTries']);
        $this->assertStringNotContainsString(self::DATA['email'], $payload['data']['command']);
        $this->assertStringContainsString(self::DATA['email'], decrypt($payload['data']['command']));
        $this->assertCount(0, Mail::mailer()->getSymfonyTransport()->messages());
        $this->assertDatabaseCount('undangan_pekerja', 1);
        $this->assertDatabaseHas('undangan_pekerja', self::DATA + ['status' => 'menunggu']);
        $this->assertDatabaseCount('pengguna', 1);
    }

    public function test_deleted_business_cannot_receive_new_members(): void
    {
        $url = $this->invite();
        $this->usaha->delete();
        $this->post($url, self::PASSWORD)->assertOk()->assertSee('tidak berlaku');
        $this->assertDatabaseCount('pengguna', 1);
    }

    public function test_failed_membership_rolls_back_account_and_invitation(): void
    {
        $url = $this->invite();
        AnggotaUsaha::creating(fn () => throw new RuntimeException('Simulasi gagal'));
        $this->withoutExceptionHandling();
        try {
            $this->post($url, self::PASSWORD);
            $this->fail('Keanggotaan seharusnya gagal');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi gagal', $e->getMessage());
        }
        $this->assertDatabaseMissing('pengguna', self::DATA);
        $this->assertDatabaseHas('undangan_pekerja', ['status' => 'menunggu', 'diterima_pada' => null]);
    }
}
