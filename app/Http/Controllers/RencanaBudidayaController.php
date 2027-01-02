<?php

namespace App\Http\Controllers;

use App\Models\JadwalBudidaya;
use App\Models\LogAudit;
use App\Models\Rekomendasi;
use App\Models\RencanaBudidaya;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class RencanaBudidayaController extends Controller
{
    public function index(Request $request): Response
    {
        $daftar = RencanaBudidaya::query()
            ->with([
                'lahan:id,nama_lahan,luas_lahan,satuan_luas',
                'referensiTanaman:id,nama_tanaman,nama_varietas',
                'asetBenih:id,nama_benih,varietas,jumlah_stok,satuan',
                'jadwalBudidaya' => fn ($query) => $query->orderBy('tanggal_mulai')->orderBy('id'),
            ])
            ->orderByDesc('dibuat_pada')
            ->orderByDesc('id')
            ->get();

        return $request->expectsJson()
            ? response()->json(['data' => $daftar])
            : Inertia::render('Dashboard', ['daftarRencana' => $daftar])->toResponse($request);
    }

    public function show(Request $request, int $id): Response
    {
        $rencana = RencanaBudidaya::query()
            ->with([
                'rekomendasi:id,status,status_kesesuaian,periode_disarankan',
                'lahan:id,nama_lahan,luas_lahan,satuan_luas',
                'referensiTanaman:id,nama_tanaman,nama_varietas',
                'asetBenih:id,nama_benih,varietas,jumlah_stok,satuan',
                'jadwalBudidaya' => fn ($query) => $query->orderBy('tanggal_mulai')->orderBy('id'),
            ])
            ->findOrFail($id);

        return $request->expectsJson()
            ? response()->json(['data' => $rencana])
            : Inertia::render('Dashboard', ['rencana' => $rencana])->toResponse($request);
    }

    /**
     * MT-11.2 (FR-13 / AC-12): Hard-block pembuatan rencana budidaya jika
     * rekomendasi terkait di database belum berstatus 'disetujui'.
     */
    public function store(Request $request): Response
    {
        $user = $request->user();
        $usahaId = $user->keanggotaanAktif()->usaha_id;

        // Validasi rekomendasi_id terlebih dahulu agar pengecekan hard-block 403
        // tetap berjalan meskipun request langsung dari Postman belum lengkap.
        $dataRekomendasi = Validator::make($request->only('rekomendasi_id'), [
            'rekomendasi_id' => [
                'bail',
                'required',
                'integer',
                'min:1',
                Rule::exists('rekomendasi', 'id')->where('usaha_id', $usahaId),
            ],
        ], [
            'rekomendasi_id.required' => 'Rekomendasi wajib dipilih.',
            'rekomendasi_id.integer' => 'ID rekomendasi harus berupa angka.',
            'rekomendasi_id.exists' => 'Rekomendasi tidak ditemukan pada usaha ini.',
        ])->validate();

        $rencana = DB::transaction(function () use ($request, $user, $usahaId, $dataRekomendasi) {
            // Baca status langsung dari database dengan lock baris (abaikan status dari payload client).
            $rekomendasi = Rekomendasi::query()
                ->lockForUpdate()
                ->findOrFail((int) $dataRekomendasi['rekomendasi_id']);

            if ($rekomendasi->status !== 'disetujui') {
                abort(403, 'Rekomendasi harus disetujui Owner terlebih dahulu');
            }

            $data = Validator::make($request->all(), [
                'nama_rencana' => ['required', 'string', 'max:150'],
                'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
                'target_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
                'aset_benih_id' => [
                    'bail',
                    'nullable',
                    'integer',
                    'min:1',
                    Rule::exists('aset_benih', 'id')->where('usaha_id', $usahaId),
                ],
                'deskripsi' => ['nullable', 'string', 'max:4000'],
                'jadwal' => ['nullable', 'array', 'max:30'],
                'jadwal.*.nama_kegiatan' => ['required', 'string', 'max:150'],
                'jadwal.*.deskripsi' => ['nullable', 'string', 'max:2000'],
                'jadwal.*.tanggal_mulai' => ['required', 'date_format:Y-m-d'],
                'jadwal.*.tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:jadwal.*.tanggal_mulai'],
                'jadwal.*.catatan' => ['nullable', 'string', 'max:2000'],
            ], [
                'nama_rencana.required' => 'Nama rencana wajib diisi.',
                'nama_rencana.max' => 'Nama rencana maksimal 150 karakter.',
                'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
                'tanggal_mulai.date_format' => 'Tanggal mulai harus menggunakan format YYYY-MM-DD.',
                'target_selesai.date_format' => 'Target selesai harus menggunakan format YYYY-MM-DD.',
                'target_selesai.after_or_equal' => 'Target selesai tidak boleh lebih awal dari tanggal mulai.',
                'aset_benih_id.exists' => 'Aset benih tidak ditemukan pada usaha ini.',
                'jadwal.*.nama_kegiatan.required' => 'Nama tahapan kegiatan wajib diisi.',
                'jadwal.*.tanggal_mulai.required' => 'Tanggal mulai tahapan wajib diisi.',
                'jadwal.*.tanggal_mulai.date_format' => 'Tanggal mulai tahapan harus menggunakan format YYYY-MM-DD.',
                'jadwal.*.tanggal_selesai.date_format' => 'Tanggal selesai tahapan harus menggunakan format YYYY-MM-DD.',
                'jadwal.*.tanggal_selesai.after_or_equal' => 'Tanggal selesai tahapan tidak boleh lebih awal dari tanggal mulai tahapan.',
            ])->validate();

            // usaha_id, lahan_id, tanaman_id, dan status wajib berasal dari server/database.
            $rencana = RencanaBudidaya::query()->create([
                'usaha_id' => $rekomendasi->usaha_id,
                'rekomendasi_id' => $rekomendasi->id,
                'lahan_id' => $rekomendasi->lahan_id,
                'tanaman_id' => $rekomendasi->tanaman_id,
                'aset_benih_id' => $data['aset_benih_id'] ?? null,
                'nama_rencana' => $data['nama_rencana'],
                'tanggal_mulai' => $data['tanggal_mulai'],
                'target_selesai' => $data['target_selesai'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'status' => 'aktif',
            ]);

            foreach ($data['jadwal'] ?? [] as $tahapan) {
                JadwalBudidaya::query()->create([
                    'rencana_id' => $rencana->id,
                    'nama_kegiatan' => $tahapan['nama_kegiatan'],
                    'deskripsi' => $tahapan['deskripsi'] ?? null,
                    'tanggal_mulai' => $tahapan['tanggal_mulai'],
                    'tanggal_selesai' => $tahapan['tanggal_selesai'] ?? null,
                    'status' => 'terjadwal',
                    'catatan' => $tahapan['catatan'] ?? null,
                ]);
            }

            LogAudit::query()->create([
                'usaha_id' => $rekomendasi->usaha_id,
                'pengguna_id' => $user->id,
                'aksi' => 'rencana_budidaya_dibuat',
                'jenis_entitas' => 'rencana_budidaya',
                'entitas_id' => $rencana->id,
                'nilai_lama' => null,
                'nilai_baru' => [
                    'rekomendasi_id' => $rekomendasi->id,
                    'nama_rencana' => $rencana->nama_rencana,
                    'jumlah_jadwal' => count($data['jadwal'] ?? []),
                ],
                'alamat_ip' => $request->ip(),
            ]);

            return $rencana;
        });

        $rencana->load([
            'lahan:id,nama_lahan,luas_lahan,satuan_luas',
            'referensiTanaman:id,nama_tanaman,nama_varietas',
            'asetBenih:id,nama_benih,varietas,jumlah_stok,satuan',
            'jadwalBudidaya' => fn ($query) => $query->orderBy('tanggal_mulai')->orderBy('id'),
        ]);

        return $request->expectsJson()
            ? response()->json([
                'message' => 'Rencana budidaya berhasil dibuat.',
                'data' => $rencana,
            ], 201)
            : to_route('rencana-budidaya.show', $rencana->id)->with('status', 'Rencana budidaya berhasil dibuat.');
    }
}
