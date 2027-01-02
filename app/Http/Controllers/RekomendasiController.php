<?php

namespace App\Http\Controllers;

use App\Http\Requests\KeputusanRekomendasiRequest;
use App\Models\LogAudit;
use App\Models\PersetujuanRekomendasi;
use App\Models\Rekomendasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class RekomendasiController extends Controller
{
    public function index(Request $request): Response
    {
        $statusFilter = $request->query('status');
        $allowedStatuses = ['menunggu_persetujuan', 'disetujui', 'ditolak'];

        $daftar = Rekomendasi::query()
            ->with([
                'lahan:id,nama_lahan,luas_lahan,satuan_luas,jenis_tanah,ph_tanah,kelembapan_tanah,sumber_air',
                'referensiTanaman:id,nama_tanaman,nama_varietas',
                'persetujuanTerbaru.penyetuju:id,nama',
            ])
            ->when(
                is_string($statusFilter) && in_array($statusFilter, $allowedStatuses, true),
                fn ($query) => $query->where('status', $statusFilter),
            )
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->get();

        return $request->expectsJson()
            ? response()->json(['data' => $daftar])
            : Inertia::render('Dashboard', [
                'daftarRekomendasi' => $daftar,
                'filterStatus' => is_string($statusFilter) && in_array($statusFilter, $allowedStatuses, true)
                    ? $statusFilter
                    : 'semua',
            ])->toResponse($request);
    }

    public function show(Request $request, int $id): Response
    {
        $rekomendasi = Rekomendasi::query()
            ->with([
                'lahan:id,nama_lahan,lokasi,luas_lahan,satuan_luas,jenis_tanah,ph_tanah,kelembapan_tanah,sumber_air',
                'referensiTanaman:id,nama_tanaman,nama_varietas,nama_sumber,versi_sumber',
                'bukti',
                'persetujuan' => fn ($query) => $query
                    ->with('penyetuju:id,nama')
                    ->orderByDesc('diputuskan_pada')
                    ->orderByDesc('id'),
            ])
            ->findOrFail($id);

        return $request->expectsJson()
            ? response()->json(['data' => $rekomendasi])
            : Inertia::render('Dashboard', ['rekomendasi' => $rekomendasi])->toResponse($request);
    }

    /**
     * MT-11.1: Simpan keputusan Owner (disetujui/ditolak) ke persetujuan_rekomendasi.
     * Persetujuan TIDAK otomatis membuat rencana budidaya atau tugas Worker.
     */
    public function keputusan(KeputusanRekomendasiRequest $request, int $id): Response
    {
        $data = $request->validated();
        $user = $request->user();

        [$rekomendasi, $persetujuan] = DB::transaction(function () use ($request, $id, $data, $user) {
            // Lock baris untuk mencegah race condition jika tombol ditekan berulang.
            $rekomendasi = Rekomendasi::query()->lockForUpdate()->findOrFail($id);
            $statusLama = $rekomendasi->status;

            $persetujuan = PersetujuanRekomendasi::query()->create([
                'rekomendasi_id' => $rekomendasi->id,
                'penyetuju_id' => $user->id,
                'keputusan' => $data['keputusan'],
                'catatan' => $data['catatan'] ?? null,
                'diputuskan_pada' => now(),
            ]);

            $rekomendasi->update([
                'status' => $data['keputusan'],
            ]);

            LogAudit::query()->create([
                'usaha_id' => $rekomendasi->usaha_id,
                'pengguna_id' => $user->id,
                'aksi' => 'rekomendasi_'.$data['keputusan'],
                'jenis_entitas' => 'rekomendasi',
                'entitas_id' => $rekomendasi->id,
                'nilai_lama' => ['status' => $statusLama],
                'nilai_baru' => [
                    'status' => $data['keputusan'],
                    'catatan' => $data['catatan'] ?? null,
                    'persetujuan_id' => $persetujuan->id,
                ],
                'alamat_ip' => $request->ip(),
            ]);

            return [$rekomendasi, $persetujuan];
        });

        $rekomendasi->load([
            'persetujuan' => fn ($query) => $query
                ->with('penyetuju:id,nama')
                ->orderByDesc('diputuskan_pada')
                ->orderByDesc('id'),
            'persetujuanTerbaru.penyetuju:id,nama',
        ]);

        $pesan = $data['keputusan'] === 'disetujui'
            ? 'Rekomendasi berhasil disetujui.'
            : 'Rekomendasi berhasil ditolak.';

        return $request->expectsJson()
            ? response()->json([
                'message' => $pesan,
                'persetujuan' => $persetujuan->load('penyetuju:id,nama'),
                'rekomendasi' => $rekomendasi,
            ])
            : to_route('rekomendasi.show', $rekomendasi->id)->with('status', $pesan);
    }
}
