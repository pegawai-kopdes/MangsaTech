<?php

namespace App\Http\Controllers;

use App\Models\Tugas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class TugasController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Tugas::class);
        $daftar = Tugas::with('pekerja:id,nama')->orderBy('tenggat')->orderBy('id')->get();

        return $request->expectsJson()
            ? response()->json($daftar)
            : Inertia::render('Dashboard', ['daftarTugas' => $daftar])->toResponse($request);
    }

    public function show(Request $request, int $tugas): Response
    {
        $item = Tugas::findOrFail($tugas);
        Gate::authorize('view', $item);
        $item->load('pekerja:id,nama', 'riwayatStatus');

        return $request->expectsJson()
            ? response()->json($item)
            : Inertia::render('Dashboard', ['tugas' => $item])->toResponse($request);
    }

    public function store(Request $request): Response
    {
        Gate::authorize('create', Tugas::class);
        $item = Tugas::create($this->validatedData($request) + [
            'usaha_id' => $request->user()->keanggotaanAktif()->usaha_id,
            'dibuat_oleh' => $request->user()->id,
            'status' => 'belum_dikerjakan',
        ]);

        return $request->expectsJson() ? response()->json($item, 201) : to_route('tugas.index');
    }

    public function update(Request $request, int $tugas): Response
    {
        $item = Tugas::findOrFail($tugas);
        Gate::authorize('update', $item);
        $item->update($this->validatedData($request, $item));

        return $request->expectsJson() ? response()->json($item) : to_route('tugas.index');
    }

    public function destroy(Request $request, int $tugas): Response
    {
        $item = Tugas::findOrFail($tugas);
        Gate::authorize('delete', $item);
        $item->delete();

        return $request->expectsJson() ? response()->noContent() : to_route('tugas.index');
    }

    public function updateStatus(Request $request, int $tugas): Response
    {
        $item = DB::transaction(function () use ($request, $tugas) {
            // Scope pekerja menyembunyikan tugas orang lain. Tolak tanpa mengungkap keberadaannya.
            $item = Tugas::lockForUpdate()->find($tugas);
            abort_if(! $item, 403);
            Gate::authorize('updateStatus', $item);

            $berikutnya = match ($item->status) {
                'belum_dikerjakan' => 'sedang_dikerjakan',
                'sedang_dikerjakan' => 'selesai',
                default => null,
            };

            if (! $berikutnya || $request->input('status') !== $berikutnya) {
                throw ValidationException::withMessages(['status' => 'Urutan status tugas tidak valid.']);
            }

            $item->update(['status' => $berikutnya]);

            return $item;
        });

        return $request->expectsJson() ? response()->json($item) : to_route('tugas.index');
    }

    private function validatedData(Request $request, ?Tugas $item = null): array
    {
        $usahaId = $request->user()->keanggotaanAktif()->usaha_id;
        // Validasi pasangan tanggal dan jadwal dengan nilai tersimpan saat PATCH.
        $data = $request->all();
        if ($item && $request->isMethod('patch')) {
            $data += [
                'tanggal_mulai' => $item->tanggal_mulai->toDateString(),
                'tenggat' => $item->tenggat->toDateString(),
            ] + $item->getAttributes();
        } else {
            $data += ['jadwal_id' => null];
        }

        return Validator::make($data, [
            'nama_tugas' => ['required', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tenggat' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'rencana_id' => ['bail', 'required', 'integer', Rule::exists('rencana_budidaya', 'id')->where('usaha_id', $usahaId)],
            'jadwal_id' => ['bail', 'nullable', 'integer', Rule::exists('jadwal_budidaya', 'id')
                ->where('rencana_id', (int) ($data['rencana_id'] ?? 0))],
            'ditugaskan_kepada' => [
                'bail', 'required', 'integer',
                Rule::exists('anggota_usaha', 'pengguna_id')
                    ->where('usaha_id', $usahaId)->where('peran', 'pekerja')->where('status', 'aktif'),
                Rule::exists('pengguna', 'id')->where('status', 'aktif'),
            ],
        ])->validate();
    }
}
