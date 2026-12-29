<?php

namespace Tests\Feature\Auth;

use App\Models\AnggotaUsaha;
use App\Models\CatatanCuaca;
use App\Models\Lahan;
use App\Models\Usaha;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class UsahaScopeTest extends TestCase
{
    use RefreshDatabase;

    private function usaha(User $owner): Usaha
    {
        $usaha = $owner->usahaDimiliki()->create(['nama_usaha' => 'Kebun']);
        $usaha->anggotaUsaha()->create(['pengguna_id' => $owner->id, 'peran' => 'pemilik']);
        $lahan = $usaha->lahan()->create(['nama_lahan' => 'Sawah', 'luas_lahan' => 2, 'jenis_tanah' => 'Liat']);
        CatatanCuaca::create([
            'lahan_id' => $lahan->id, 'nama_sumber' => 'BMKG',
            'jenis_data' => 'observasi', 'diambil_pada' => now(),
        ]);

        return $usaha;
    }

    public function test_binding_and_related_records_are_isolated(): void
    {
        Route::middleware(['web', 'auth', 'peran:pemilik'])
            ->get('/uji/lahan/{lahan}', fn (Lahan $lahan) => $lahan);
        $owner = User::factory()->create();
        $a = $this->usaha($owner);
        $b = $this->usaha(User::factory()->create());
        $this->assertSame(0, Lahan::count());

        $this->actingAs($owner);
        $this->assertSame($a->id, Usaha::sole()->id);
        $this->assertNull(Usaha::find($b->id));
        $this->assertSame($a->id, AnggotaUsaha::sole()->usaha_id);
        $lahan = Lahan::sole();
        $this->assertSame($lahan->id, CatatanCuaca::sole()->lahan_id);
        $asing = Lahan::withoutGlobalScope('usaha')->where('usaha_id', $b->id)->sole();
        $this->get('/uji/lahan/'.$lahan->id)->assertOk();
        $this->get('/uji/lahan/'.$asing->id.'?usaha_id='.$b->id)->assertNotFound();
    }

    public function test_roles_are_separate_and_revocation_takes_effect(): void
    {
        $owner = User::factory()->create();
        $usaha = $this->usaha($owner);
        $worker = User::factory()->create();
        $anggota = $usaha->anggotaUsaha()->create(['pengguna_id' => $worker->id, 'peran' => 'pekerja']);
        $this->post('/login', ['email' => $worker->email, 'password' => 'password'])
            ->assertRedirect(route('worker.dashboard'));
        $this->get('/worker/dashboard')->assertOk();
        $this->get('/dashboard')->assertForbidden();
        $anggota->update(['status' => 'nonaktif']);
        $this->get('/worker/dashboard')->assertForbidden();
        $this->assertSame(0, Lahan::count());

        $this->actingAs($owner)->get('/dashboard')->assertOk();
        $this->get('/worker/dashboard')->assertForbidden();
    }
}
