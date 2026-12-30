<?php

namespace App\Http\Controllers;

use App\Models\Usaha;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class UsahaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'usaha' => Usaha::firstOrFail(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->profil($request);
        $user = $request->user();

        $anggota = DB::transaction(function () use ($user, $data) {
            $usaha = $user->usahaDimiliki()->create($data);

            return $usaha->anggotaUsaha()->create([
                'pengguna_id' => $user->id,
                'peran' => 'pemilik',
                'status' => 'aktif',
                'bergabung_pada' => now(),
            ]);
        });
        $request->session()->put('keanggotaan_aktif', $anggota->id);

        return to_route('usaha.index');
    }

    public function update(Request $request, int $usaha): RedirectResponse
    {
        Usaha::findOrFail($usaha)->update($this->profil($request));

        return to_route('usaha.index');
    }

    public function destroy(Request $request, int $usaha): RedirectResponse
    {
        Usaha::findOrFail($usaha)->delete();
        $request->session()->forget('keanggotaan_aktif');

        $anggota = $request->user()->keanggotaanAktif();
        if (! $anggota) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login');
        }

        return to_route($anggota->peran === 'pemilik'
            ? 'usaha.index' : 'worker.dashboard');
    }

    private function profil(Request $request): array
    {
        return $request->validate([
            'nama_usaha' => $request->isMethod('patch')
                ? 'sometimes|required|string|max:150' : 'required|string|max:150',
            'alamat' => 'nullable|string|max:1000',
            'deskripsi' => 'nullable|string|max:2000',
        ]);
    }
}
