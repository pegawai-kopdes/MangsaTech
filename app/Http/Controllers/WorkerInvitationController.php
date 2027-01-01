<?php

namespace App\Http\Controllers;

use App\Models\UndanganPekerja;
use App\Models\Usaha;
use App\Models\User;
use App\Notifications\Peristiwa;
use App\Notifications\UndanganWorker;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class WorkerInvitationController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $usaha = Usaha::where('pemilik_id', $request->user()->id)->firstOrFail();
        if (is_string($request->email)) {
            $request->merge(['email' => Str::lower($request->email)]);
        }

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:pengguna,email'],
        ]);

        $token = Str::random(64);
        $undangan = $usaha->undanganPekerja()->create([
            ...$data,
            'diundang_oleh' => $request->user()->id,
            'hash_token' => hash('sha256', $token),
            'kedaluwarsa_pada' => now()->addDays(3),
            'status' => 'menunggu',
        ]);

        Notification::route('mail', $data['email'])->notify(new UndanganWorker($undangan->id, $token));

        return back()->with('status', 'Undangan tersimpan dan email masuk antrean.');
    }

    public function show(string $token): Response
    {
        $undangan = $this->findInvitation($token);

        return $this->page($undangan, $this->problem($undangan));
    }

    public function activate(Request $request, string $token): Response|RedirectResponse
    {
        try {
            return DB::transaction(function () use ($request, $token) {
                $undangan = $this->findInvitation($token, lock: true);
                if ($problem = $this->problem($undangan)) {
                    return $this->page($undangan, $problem);
                }

                $validator = Validator::make($request->only('password', 'password_confirmation'), [
                    'password' => ['required', 'string', 'confirmed', Password::defaults()],
                ]);
                if ($validator->fails()) {
                    return $this->page($undangan, error: $validator->errors()->first(), status: 422);
                }

                $user = User::create([
                    'nama' => $undangan->nama,
                    'email' => $undangan->email,
                    'kata_sandi' => $request->password,
                    'email_diverifikasi_pada' => now(),
                ]);
                $user->keanggotaanUsaha()->create([
                    'usaha_id' => $undangan->usaha_id,
                    'peran' => 'pekerja',
                    'status' => 'aktif',
                    'bergabung_pada' => now(),
                ]);
                $undangan->update(['status' => 'diterima', 'diterima_pada' => now()]);

                $user->notify(new Peristiwa(
                    'undangan_worker', 'Undangan diterima', 'Akun Pekerja Anda sudah aktif.',
                    'undangan_pekerja', $undangan->id, $undangan->usaha_id, untukPekerja: true,
                ));

                return to_route('login')->with('status', 'Akun Pekerja sudah aktif. Silakan masuk.');
            });
        } catch (UniqueConstraintViolationException $e) {
            // Dua undangan berbeda untuk alamat yang sama bisa diproses bersamaan.
            $undangan = $this->findInvitation($token);
            if ($problem = $this->problem($undangan)) {
                return $this->page($undangan, $problem);
            }

            throw $e;
        }
    }

    private function findInvitation(string $token, bool $lock = false): ?UndanganPekerja
    {
        // Penerima belum memiliki sesi usaha. Batasi pencarian dengan hash unik.
        return UndanganPekerja::withoutGlobalScope('usaha')
            ->where('hash_token', hash('sha256', $token))
            ->with(['usaha' => fn ($query) => $query->withoutGlobalScope('usaha')])
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();
    }

    private function problem(?UndanganPekerja $undangan): ?string
    {
        if (! $undangan) {
            return 'Tautan undangan tidak valid.';
        }
        if ($undangan->diterima_pada || $undangan->status === 'diterima') {
            return 'Undangan ini sudah digunakan. Silakan masuk dengan akun Anda.';
        }
        if ($undangan->status === 'kedaluwarsa' || $undangan->kedaluwarsa_pada->lte(now())) {
            return 'Undangan ini sudah kedaluwarsa. Minta pemilik usaha mengirim undangan baru.';
        }
        if ($undangan->status !== 'menunggu' || ! $undangan->usaha || blank($undangan->nama)) {
            return 'Undangan ini tidak berlaku. Hubungi pemilik usaha.';
        }
        if (User::where('email', $undangan->email)->exists()) {
            return 'Email sudah terdaftar. Silakan masuk atau hubungi pemilik usaha.';
        }

        return null;
    }

    private function page(?UndanganPekerja $undangan, ?string $problem = null, ?string $error = null, int $status = 200): Response
    {
        return response()->view('undangan', compact('undangan', 'problem', 'error'), $status, [
            'Cache-Control' => 'no-store, private',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }
}
