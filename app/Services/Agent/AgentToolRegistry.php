<?php

namespace App\Services\Agent;

use App\Models\AsetBenih;
use App\Models\BuktiRekomendasi;
use App\Models\CatatanCuaca;
use App\Models\JadwalBudidaya;
use App\Models\KebutuhanTanaman;
use App\Models\Lahan;
use App\Models\PeriodePranataMangsa;
use App\Models\ReferensiTanaman;
use App\Models\Rekomendasi;
use App\Models\RencanaBudidaya;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class AgentToolRegistry
{
    /**
     * Daftar 11 tool resmi sesuai PRD Bab 8.3.
     *
     * @var list<string>
     */
    public const ALLOWED_TOOLS = [
        'ambil_data_lahan',
        'ambil_aset_benih',
        'ambil_data_tanaman',
        'ambil_data_cuaca_bmkg',
        'ambil_data_pranata_mangsa',
        'analisis_kesesuaian_tanaman',
        'analisis_waktu_budidaya',
        'cari_tanaman_alternatif',
        'simpan_rekomendasi',
        'buat_rencana_budidaya',
        'buat_jadwal_kegiatan',
    ];

    /**
     * Parameter sensitif yang TIDAK boleh ditentukan oleh AI/prompt.
     * Jika tetap dikirim LLM, seluruh kunci ini dibuang sebelum validasi.
     *
     * @var list<string>
     */
    private const BLOCKED_INPUT_KEYS = [
        'usaha_id',
        'pengguna_id',
        'user_id',
        'eksekusi_id',
        'eksekusi_agen_id',
        'diminta_oleh',
        'sql',
        'query',
        'raw_sql',
    ];

    /**
     * Definisi skema JSON parameter untuk ke-11 tool (format OpenAI function calling).
     * Sengaja tidak menyertakan usaha_id atau field identitas sistem.
     *
     * @return list<array<string, mixed>>
     */
    public function getToolDefinitions(): array
    {
        return [
            $this->makeSchema(
                'ambil_data_lahan',
                'Mengambil kondisi lahan milik usaha yang sedang dianalisis (tanah, pH, kelembapan, sumber air, luas, koordinat).',
                [
                    'lahan_id' => [
                        'type' => 'integer',
                        'description' => 'ID lahan spesifik milik usaha. Kosongkan untuk menampilkan daftar lahan aktif usaha.',
                    ],
                ],
                []
            ),
            $this->makeSchema(
                'ambil_aset_benih',
                'Mengambil daftar aset dan stok benih yang dimiliki usaha.',
                [
                    'tanaman_id' => [
                        'type' => 'integer',
                        'description' => 'Filter opsional berdasarkan ID referensi tanaman.',
                    ],
                    'hanya_tersedia' => [
                        'type' => 'boolean',
                        'description' => 'Jika true, hanya menampilkan benih dengan stok > 0 dan belum kedaluwarsa.',
                    ],
                ],
                []
            ),
            $this->makeSchema(
                'ambil_data_tanaman',
                'Mengambil referensi tanaman dan parameter kebutuhan tumbuh agronomi terstruktur.',
                [
                    'tanaman_id' => [
                        'type' => 'integer',
                        'description' => 'ID referensi tanaman.',
                    ],
                    'nama_tanaman' => [
                        'type' => 'string',
                        'description' => 'Pencarian opsional berdasarkan nama tanaman.',
                    ],
                ],
                []
            ),
            $this->makeSchema(
                'ambil_data_cuaca_bmkg',
                'Mengambil data cuaca BMKG terbaru dari sistem untuk lahan tertentu beserta status kesegaran dan waktu pengambilan.',
                [
                    'lahan_id' => [
                        'type' => 'integer',
                        'description' => 'ID lahan yang akan diperiksa kondisi cuacanya.',
                    ],
                ],
                ['lahan_id']
            ),
            $this->makeSchema(
                'ambil_data_pranata_mangsa',
                'Mengambil referensi kalender musim tradisional Pranata Mangsa sebagai konteks pendukung (bukan pengganti prakiraan cuaca BMKG).',
                [
                    'nama_wilayah' => [
                        'type' => 'string',
                        'description' => 'Nama wilayah referensi opsional (contoh: Jawa Tengah).',
                    ],
                    'nomor_urut' => [
                        'type' => 'integer',
                        'description' => 'Nomor urut periode mangsa opsional (1-12).',
                    ],
                ],
                []
            ),
            $this->makeSchema(
                'analisis_kesesuaian_tanaman',
                'Mengevaluasi kesesuaian lahan terhadap tanaman menggunakan aturan agronomi terstruktur dari database (deterministik).',
                [
                    'lahan_id' => [
                        'type' => 'integer',
                        'description' => 'ID lahan yang dianalisis.',
                    ],
                    'tanaman_id' => [
                        'type' => 'integer',
                        'description' => 'ID referensi tanaman yang diminta Owner.',
                    ],
                ],
                ['lahan_id', 'tanaman_id']
            ),
            $this->makeSchema(
                'analisis_waktu_budidaya',
                'Mengevaluasi pertimbangan waktu tanam berdasarkan cuaca BMKG, konteks Pranata Mangsa, dan estimasi lama tumbuh tanaman.',
                [
                    'lahan_id' => [
                        'type' => 'integer',
                        'description' => 'ID lahan yang dianalisis.',
                    ],
                    'tanaman_id' => [
                        'type' => 'integer',
                        'description' => 'ID referensi tanaman.',
                    ],
                ],
                ['lahan_id', 'tanaman_id']
            ),
            $this->makeSchema(
                'cari_tanaman_alternatif',
                'Mencari tanaman alternatif berdasarkan stok aset benih milik usaha yang memiliki data agronomi lengkap dan cocok dengan kondisi lahan.',
                [
                    'lahan_id' => [
                        'type' => 'integer',
                        'description' => 'ID lahan yang dianalisis.',
                    ],
                    'tanaman_id_dikecualikan' => [
                        'type' => 'integer',
                        'description' => 'ID tanaman utama yang tidak sesuai agar tidak muncul kembali sebagai alternatif.',
                    ],
                ],
                ['lahan_id']
            ),
            $this->makeSchema(
                'simpan_rekomendasi',
                'Menyimpan hasil analisis sebagai rekomendasi baru dengan status wajib menunggu_persetujuan Owner.',
                [
                    'lahan_id' => ['type' => 'integer', 'description' => 'ID lahan.'],
                    'tanaman_id' => ['type' => 'integer', 'description' => 'ID referensi tanaman yang diminta.'],
                    'status_kesesuaian' => [
                        'type' => 'string',
                        'description' => 'Status kesesuaian dari analisis_kesesuaian_tanaman: Sesuai, Sesuai Bersyarat, Tidak Sesuai, atau Data Tidak Lengkap.',
                    ],
                    'periode_disarankan' => ['type' => 'string', 'description' => 'Pertimbangan waktu tanam yang disarankan.'],
                    'hasil_analisis' => ['type' => 'object', 'description' => 'Ringkasan analisis terstruktur.'],
                    'faktor_pendukung' => [
                        'type' => 'array',
                        'items' => ['type' => 'string'],
                        'description' => 'Daftar faktor pendukung.',
                    ],
                    'faktor_pembatas' => [
                        'type' => 'array',
                        'items' => ['type' => 'string'],
                        'description' => 'Daftar faktor pembatas.',
                    ],
                    'alternatif' => [
                        'type' => 'array',
                        'items' => ['type' => 'object'],
                        'description' => 'Daftar alternatif dari output cari_tanaman_alternatif (kosongkan jika tidak ada).',
                    ],
                    'risiko' => [
                        'type' => 'array',
                        'items' => ['type' => 'string'],
                        'description' => 'Risiko dan ketidakpastian.',
                    ],
                    'keterbatasan' => ['type' => 'string', 'description' => 'Keterbatasan data atau analisis.'],
                    'bukti_sumber' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'jenis_sumber' => ['type' => 'string'],
                                'nama_sumber' => ['type' => 'string'],
                                'versi_sumber' => ['type' => 'string'],
                                'url_sumber' => ['type' => 'string'],
                                'data_bukti' => ['type' => 'object'],
                                'diambil_pada' => ['type' => 'string'],
                            ],
                        ],
                        'description' => 'Daftar sumber bukti pendukung (BMKG, agronomi, Pranata Mangsa, lahan).',
                    ],
                ],
                ['lahan_id', 'tanaman_id', 'status_kesesuaian', 'keterbatasan']
            ),
            $this->makeSchema(
                'buat_rencana_budidaya',
                'Membuat rencana budidaya HANYA dari rekomendasi yang sudah berstatus disetujui oleh Owner (aturan approval MT-11).',
                [
                    'rekomendasi_id' => ['type' => 'integer', 'description' => 'ID rekomendasi yang sudah disetujui Owner.'],
                    'aset_benih_id' => ['type' => 'integer', 'description' => 'ID aset benih milik usaha (opsional).'],
                    'nama_rencana' => ['type' => 'string', 'description' => 'Nama rencana budidaya.'],
                    'tanggal_mulai' => ['type' => 'string', 'description' => 'Tanggal mulai format YYYY-MM-DD.'],
                    'target_selesai' => ['type' => 'string', 'description' => 'Target selesai format YYYY-MM-DD (opsional).'],
                    'deskripsi' => ['type' => 'string', 'description' => 'Deskripsi ringkas rencana budidaya.'],
                ],
                ['rekomendasi_id', 'nama_rencana', 'tanggal_mulai']
            ),
            $this->makeSchema(
                'buat_jadwal_kegiatan',
                'Menyimpan rancangan jadwal tahapan kegiatan pada rencana budidaya yang berasal dari rekomendasi disetujui.',
                [
                    'rencana_id' => ['type' => 'integer', 'description' => 'ID rencana budidaya milik usaha.'],
                    'kegiatan' => [
                        'type' => 'array',
                        'items' => [
                            'type' => 'object',
                            'properties' => [
                                'nama_kegiatan' => ['type' => 'string'],
                                'deskripsi' => ['type' => 'string'],
                                'tanggal_mulai' => ['type' => 'string'],
                                'tanggal_selesai' => ['type' => 'string'],
                                'catatan' => ['type' => 'string'],
                            ],
                            'required' => ['nama_kegiatan', 'tanggal_mulai'],
                        ],
                        'description' => 'Daftar tahapan kegiatan budidaya.',
                    ],
                ],
                ['rencana_id', 'kegiatan']
            ),
        ];
    }

    /**
     * Eksekusi tool tervalidasi dengan isolasi usaha_id dari backend.
     *
     * @param  array<string, mixed>  $rawArgs
     * @return array{
     *     status: 'berhasil'|'ditolak'|'gagal',
     *     sanitized_input: array<string, mixed>,
     *     ignored_keys: list<string>,
     *     output: array<string, mixed>,
     *     error: ?string
     * }
     */
    public function execute(string $toolName, array $rawArgs, AgentContext $context): array
    {
        if (! in_array($toolName, self::ALLOWED_TOOLS, true)) {
            return [
                'status' => 'ditolak',
                'sanitized_input' => [],
                'ignored_keys' => array_keys($rawArgs),
                'output' => [
                    'ok' => false,
                    'pesan' => "Tool '{$toolName}' tidak terdaftar dalam whitelist sistem.",
                ],
                'error' => "Tool tidak dikenal: {$toolName}",
            ];
        }

        // Buang paksa usaha_id dan kunci sensitif lain jika disisipkan prompt/LLM.
        $ignoredKeys = array_values(array_intersect(array_keys($rawArgs), self::BLOCKED_INPUT_KEYS));
        $sanitized = Arr::except($rawArgs, self::BLOCKED_INPUT_KEYS);

        // Khusus simpan_rekomendasi: abaikan field status jika LLM mencoba memaksanya.
        if ($toolName === 'simpan_rekomendasi' && array_key_exists('status', $sanitized)) {
            $ignoredKeys[] = 'status';
            unset($sanitized['status']);
        }

        try {
            $output = match ($toolName) {
                'ambil_data_lahan' => $this->ambilDataLahan($sanitized, $context),
                'ambil_aset_benih' => $this->ambilAsetBenih($sanitized, $context),
                'ambil_data_tanaman' => $this->ambilDataTanaman($sanitized),
                'ambil_data_cuaca_bmkg' => $this->ambilDataCuacaBmkg($sanitized, $context),
                'ambil_data_pranata_mangsa' => $this->ambilDataPranataMangsa($sanitized),
                'analisis_kesesuaian_tanaman' => $this->analisisKesesuaianTanaman($sanitized, $context),
                'analisis_waktu_budidaya' => $this->analisisWaktuBudidaya($sanitized, $context),
                'cari_tanaman_alternatif' => $this->cariTanamanAlternatif($sanitized, $context),
                'simpan_rekomendasi' => $this->simpanRekomendasi($sanitized, $context),
                'buat_rencana_budidaya' => $this->buatRencanaBudidaya($sanitized, $context),
                'buat_jadwal_kegiatan' => $this->buatJadwalKegiatan($sanitized, $context),
            };

            $ok = (bool) ($output['ok'] ?? true);

            return [
                'status' => $ok ? 'berhasil' : 'ditolak',
                'sanitized_input' => $sanitized,
                'ignored_keys' => $ignoredKeys,
                'output' => $output,
                'error' => $ok ? null : (string) ($output['pesan'] ?? 'Permintaan tool ditolak oleh validasi backend.'),
            ];
        } catch (\Throwable $e) {
            return [
                'status' => 'gagal',
                'sanitized_input' => $sanitized,
                'ignored_keys' => $ignoredKeys,
                'output' => [
                    'ok' => false,
                    'pesan' => 'Terjadi kesalahan internal saat menjalankan tool.',
                ],
                'error' => mb_substr($e->getMessage(), 0, 500),
            ];
        }
    }

    /**
     * Tool 1: ambil_data_lahan
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function ambilDataLahan(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'lahan_id' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $query = Lahan::query()->where('usaha_id', $context->usahaId);

        if (isset($args['lahan_id'])) {
            $lahan = $query->find((int) $args['lahan_id']);

            if (! $lahan) {
                return [
                    'ok' => false,
                    'pesan' => 'Lahan tidak ditemukan pada usaha ini.',
                ];
            }

            return [
                'ok' => true,
                'sumber' => 'database.lahan',
                'diambil_pada' => now()->toIso8601String(),
                'data' => $this->formatLahan($lahan),
            ];
        }

        $daftarLahan = $query->orderBy('nama_lahan')->get();

        return [
            'ok' => true,
            'sumber' => 'database.lahan',
            'diambil_pada' => now()->toIso8601String(),
            'jumlah' => $daftarLahan->count(),
            'data' => $daftarLahan->map(fn (Lahan $l) => $this->formatLahan($l))->values()->all(),
        ];
    }

    /**
     * Tool 2: ambil_aset_benih
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function ambilAsetBenih(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'tanaman_id' => ['nullable', 'integer', 'min:1'],
            'hanya_tersedia' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $hanyaTersedia = (bool) ($args['hanya_tersedia'] ?? true);

        $query = AsetBenih::query()
            ->with('referensiTanaman.kebutuhanTanaman')
            ->where('usaha_id', $context->usahaId);

        if (isset($args['tanaman_id'])) {
            $query->where('tanaman_id', (int) $args['tanaman_id']);
        }

        if ($hanyaTersedia) {
            $today = Carbon::today()->toDateString();
            $query->where('jumlah_stok', '>', 0)
                ->where(function ($sub) use ($today) {
                    $sub->whereNull('tanggal_kedaluwarsa')
                        ->orWhere('tanggal_kedaluwarsa', '>=', $today);
                });
        }

        $items = $query->orderBy('nama_benih')->get();

        return [
            'ok' => true,
            'sumber' => 'database.aset_benih',
            'diambil_pada' => now()->toIso8601String(),
            'jumlah' => $items->count(),
            'data' => $items->map(function (AsetBenih $benih) {
                $tanaman = $benih->referensiTanaman;

                return [
                    'id' => $benih->id,
                    'tanaman_id' => $benih->tanaman_id,
                    'nama_benih' => $benih->nama_benih,
                    'varietas' => $benih->varietas,
                    'jumlah_stok' => (float) $benih->jumlah_stok,
                    'satuan' => $benih->satuan,
                    'kondisi' => $benih->kondisi,
                    'tanggal_kedaluwarsa' => $benih->tanggal_kedaluwarsa?->toDateString(),
                    'nama_tanaman' => $tanaman?->nama_tanaman,
                    'data_agronomi_lengkap' => $this->hasAgronomyData($tanaman?->kebutuhanTanaman),
                ];
            })->values()->all(),
        ];
    }

    /**
     * Tool 3: ambil_data_tanaman
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function ambilDataTanaman(array $args): array
    {
        $validator = Validator::make($args, [
            'tanaman_id' => ['nullable', 'integer', 'min:1'],
            'nama_tanaman' => ['nullable', 'string', 'max:150'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $query = ReferensiTanaman::query()
            ->with('kebutuhanTanaman')
            ->where('aktif', true);

        if (isset($args['tanaman_id'])) {
            $tanaman = $query->find((int) $args['tanaman_id']);

            if (! $tanaman) {
                return [
                    'ok' => false,
                    'pesan' => 'Referensi tanaman aktif tidak ditemukan.',
                ];
            }

            return [
                'ok' => true,
                'sumber' => $tanaman->nama_sumber,
                'versi_sumber' => $tanaman->versi_sumber,
                'diambil_pada' => now()->toIso8601String(),
                'data' => $this->formatTanaman($tanaman),
            ];
        }

        if (! empty($args['nama_tanaman'])) {
            $term = trim((string) $args['nama_tanaman']);
            $query->where('nama_tanaman', 'like', "%{$term}%");
        }

        $list = $query->orderBy('nama_tanaman')->limit(20)->get();

        return [
            'ok' => true,
            'sumber' => 'database.referensi_tanaman',
            'diambil_pada' => now()->toIso8601String(),
            'jumlah' => $list->count(),
            'data' => $list->map(fn (ReferensiTanaman $t) => $this->formatTanaman($t))->values()->all(),
        ];
    }

    /**
     * Tool 4: ambil_data_cuaca_bmkg
     * Catatan: tabel catatan_cuaca tidak memiliki usaha_id, sehingga wajib
     * diverifikasi melalui kepemilikan lahan.usaha_id.
     * Fallback saat MT-07 (WeatherService) belum ter-merge: baca catatan terbaru.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function ambilDataCuacaBmkg(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'lahan_id' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $lahan = Lahan::query()
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['lahan_id']);

        if (! $lahan) {
            return [
                'ok' => false,
                'pesan' => 'Lahan tidak ditemukan pada usaha ini.',
            ];
        }

        $cuaca = CatatanCuaca::query()
            ->where('lahan_id', $lahan->id)
            ->latest('diambil_pada')
            ->first();

        if (! $cuaca) {
            return [
                'ok' => true,
                'status_data' => 'tidak_tersedia',
                'lahan_id' => $lahan->id,
                'nama_sumber' => 'BMKG',
                'diambil_pada' => null,
                'catatan' => 'Data cuaca BMKG belum tersedia untuk lahan ini. Jangan mengarang nilai cuaca.',
                'data' => null,
            ];
        }

        $isStale = $cuaca->diambil_pada !== null && $cuaca->diambil_pada->lt(now()->subHours(24));

        return [
            'ok' => true,
            'status_data' => $isStale ? 'stale' : 'tersedia',
            'lahan_id' => $lahan->id,
            'nama_sumber' => $cuaca->nama_sumber,
            'diambil_pada' => $cuaca->diambil_pada?->toIso8601String(),
            'catatan' => $isStale
                ? 'Data cuaca merupakan catatan terakhir (>24 jam) dan ditandai stale.'
                : 'Data cuaca tersedia dan mutakhir.',
            'data' => [
                'jenis_data' => $cuaca->jenis_data,
                'diamati_pada' => $cuaca->diamati_pada?->toIso8601String(),
                'diprakirakan_pada' => $cuaca->diprakirakan_pada?->toIso8601String(),
                'suhu' => $cuaca->suhu !== null ? (float) $cuaca->suhu : null,
                'kelembapan_udara' => $cuaca->kelembapan_udara !== null ? (float) $cuaca->kelembapan_udara : null,
                'curah_hujan' => $cuaca->curah_hujan !== null ? (float) $cuaca->curah_hujan : null,
                'kecepatan_angin' => $cuaca->kecepatan_angin !== null ? (float) $cuaca->kecepatan_angin : null,
            ],
        ];
    }

    /**
     * Tool 5: ambil_data_pranata_mangsa
     * Fallback saat MT-08 (PranataMangsaService) belum ter-merge.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function ambilDataPranataMangsa(array $args): array
    {
        $validator = Validator::make($args, [
            'nama_wilayah' => ['nullable', 'string', 'max:150'],
            'nomor_urut' => ['nullable', 'integer', 'min:1', 'max:12'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $query = PeriodePranataMangsa::query();

        if (! empty($args['nama_wilayah'])) {
            $wilayah = trim((string) $args['nama_wilayah']);
            $query->where('nama_wilayah', 'like', "%{$wilayah}%");
        }

        if (isset($args['nomor_urut'])) {
            $query->where('nomor_urut', (int) $args['nomor_urut']);
        }

        $periods = $query->orderBy('nomor_urut')->get();

        if ($periods->isEmpty()) {
            return [
                'ok' => true,
                'status_data' => 'tidak_tersedia',
                'catatan' => 'Referensi Pranata Mangsa belum tersedia untuk filter yang diminta. Pranata Mangsa hanya konteks pendukung, bukan pengganti prakiraan cuaca BMKG.',
                'data' => [],
            ];
        }

        return [
            'ok' => true,
            'status_data' => 'tersedia',
            'sumber' => 'database.periode_pranata_mangsa',
            'diambil_pada' => now()->toIso8601String(),
            'catatan' => 'Pranata Mangsa digunakan sebagai konteks musim tradisional pendukung, bukan pengganti prakiraan cuaca BMKG.',
            'data' => $periods->map(fn (PeriodePranataMangsa $p) => [
                'id' => $p->id,
                'nama_wilayah' => $p->nama_wilayah,
                'nama_mangsa' => $p->nama_mangsa,
                'nomor_urut' => $p->nomor_urut,
                'acuan_awal' => $p->acuan_awal,
                'acuan_akhir' => $p->acuan_akhir,
                'deskripsi' => $p->deskripsi,
                'konteks_pertanian' => $p->konteks_pertanian,
                'nama_sumber' => $p->nama_sumber,
                'versi_sumber' => $p->versi_sumber,
            ])->values()->all(),
        ];
    }

    /**
     * Tool 6: analisis_kesesuaian_tanaman
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function analisisKesesuaianTanaman(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'lahan_id' => ['required', 'integer', 'min:1'],
            'tanaman_id' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $lahan = Lahan::query()
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['lahan_id']);

        if (! $lahan) {
            return [
                'ok' => false,
                'pesan' => 'Lahan tidak ditemukan pada usaha ini.',
            ];
        }

        $tanaman = ReferensiTanaman::query()
            ->with('kebutuhanTanaman')
            ->where('aktif', true)
            ->find((int) $args['tanaman_id']);

        if (! $tanaman) {
            return [
                'ok' => false,
                'pesan' => 'Referensi tanaman aktif tidak ditemukan.',
            ];
        }

        $cuaca = CatatanCuaca::query()
            ->where('lahan_id', $lahan->id)
            ->latest('diambil_pada')
            ->first();

        return $this->evaluateSuitability($lahan, $tanaman, $cuaca);
    }

    /**
     * Tool 7: analisis_waktu_budidaya
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function analisisWaktuBudidaya(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'lahan_id' => ['required', 'integer', 'min:1'],
            'tanaman_id' => ['required', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $lahan = Lahan::query()
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['lahan_id']);

        if (! $lahan) {
            return [
                'ok' => false,
                'pesan' => 'Lahan tidak ditemukan pada usaha ini.',
            ];
        }

        $tanaman = ReferensiTanaman::query()
            ->with('kebutuhanTanaman')
            ->where('aktif', true)
            ->find((int) $args['tanaman_id']);

        if (! $tanaman) {
            return [
                'ok' => false,
                'pesan' => 'Referensi tanaman aktif tidak ditemukan.',
            ];
        }

        $cuaca = CatatanCuaca::query()
            ->where('lahan_id', $lahan->id)
            ->latest('diambil_pada')
            ->first();

        $kebutuhan = $tanaman->kebutuhanTanaman;
        $lamaTumbuh = $kebutuhan?->lama_tumbuh_hari;
        $catatanWaktu = [];

        if (! $cuaca) {
            $statusCuaca = 'tidak_tersedia';
            $catatanWaktu[] = 'Data cuaca BMKG belum tersedia; verifikasi prakiraan lokal sebelum menentukan tanggal tanam.';
        } elseif ($cuaca->diambil_pada !== null && $cuaca->diambil_pada->lt(now()->subHours(24))) {
            $statusCuaca = 'stale';
            $catatanWaktu[] = 'Data cuaca terakhir berusia lebih dari 24 jam (diambil pada '.$cuaca->diambil_pada->toIso8601String().').';
        } else {
            $statusCuaca = 'tersedia';
            $catatanWaktu[] = 'Data cuaca BMKG tersedia sebagai pertimbangan jangka pendek.';
        }

        $periodeList = PeriodePranataMangsa::query()->orderBy('nomor_urut')->get();

        return [
            'ok' => true,
            'lahan_id' => $lahan->id,
            'tanaman_id' => $tanaman->id,
            'nama_tanaman' => $tanaman->nama_tanaman,
            'lama_tumbuh_hari' => $lamaTumbuh,
            'estimasi_panen_jika_mulai_hari_ini' => $lamaTumbuh !== null
                ? Carbon::today()->addDays($lamaTumbuh)->toDateString()
                : null,
            'status_cuaca' => $statusCuaca,
            'cuaca_terakhir' => $cuaca ? [
                'nama_sumber' => $cuaca->nama_sumber,
                'suhu' => $cuaca->suhu !== null ? (float) $cuaca->suhu : null,
                'curah_hujan' => $cuaca->curah_hujan !== null ? (float) $cuaca->curah_hujan : null,
                'kelembapan_udara' => $cuaca->kelembapan_udara !== null ? (float) $cuaca->kelembapan_udara : null,
                'diambil_pada' => $cuaca->diambil_pada?->toIso8601String(),
            ] : null,
            'jumlah_periode_pranata_mangsa' => $periodeList->count(),
            'konteks_pranata_mangsa' => $periodeList->take(3)->map(fn (PeriodePranataMangsa $p) => [
                'nama_wilayah' => $p->nama_wilayah,
                'nama_mangsa' => $p->nama_mangsa,
                'acuan_awal' => $p->acuan_awal,
                'acuan_akhir' => $p->acuan_akhir,
                'konteks_pertanian' => $p->konteks_pertanian,
            ])->values()->all(),
            'pertimbangan_waktu' => $catatanWaktu,
            'keterbatasan' => 'Pranata Mangsa hanya menjadi konteks musim tradisional pendukung dan tidak menggantikan prakiraan cuaca BMKG.',
        ];
    }

    /**
     * Tool 8: cari_tanaman_alternatif (AC-10)
     * Hanya mengembalikan tanaman yang:
     *  1) Memiliki stok aset_benih > 0 milik usaha dan belum kedaluwarsa,
     *  2) Memiliki referensi_tanaman aktif dan kebutuhan_tanaman lengkap,
     *  3) Hasil evaluasi deterministik tidak berstatus 'Tidak Sesuai' atau 'Data Tidak Lengkap'.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function cariTanamanAlternatif(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'lahan_id' => ['required', 'integer', 'min:1'],
            'tanaman_id_dikecualikan' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $lahan = Lahan::query()
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['lahan_id']);

        if (! $lahan) {
            return [
                'ok' => false,
                'pesan' => 'Lahan tidak ditemukan pada usaha ini.',
            ];
        }

        $excludedId = isset($args['tanaman_id_dikecualikan']) ? (int) $args['tanaman_id_dikecualikan'] : null;
        $today = Carbon::today()->toDateString();

        $benihTersedia = AsetBenih::query()
            ->with('referensiTanaman.kebutuhanTanaman')
            ->where('usaha_id', $context->usahaId)
            ->where('jumlah_stok', '>', 0)
            ->where(function ($sub) use ($today) {
                $sub->whereNull('tanggal_kedaluwarsa')
                    ->orWhere('tanggal_kedaluwarsa', '>=', $today);
            })
            ->when($excludedId !== null, fn ($q) => $q->where('tanaman_id', '!=', $excludedId))
            ->get();

        $cuaca = CatatanCuaca::query()
            ->where('lahan_id', $lahan->id)
            ->latest('diambil_pada')
            ->first();

        $alternatif = [];
        $kandidatDilewati = [];

        foreach ($benihTersedia->groupBy('tanaman_id') as $tanamanId => $grupBenih) {
            /** @var AsetBenih $benihUtama */
            $benihUtama = $grupBenih->first();
            $tanaman = $benihUtama->referensiTanaman;

            if (! $tanaman || ! $tanaman->aktif) {
                $kandidatDilewati[] = [
                    'tanaman_id' => (int) $tanamanId,
                    'alasan' => 'Referensi tanaman tidak aktif atau tidak ditemukan.',
                ];
                continue;
            }

            if (! $this->hasAgronomyData($tanaman->kebutuhanTanaman)) {
                $kandidatDilewati[] = [
                    'tanaman_id' => $tanaman->id,
                    'nama_tanaman' => $tanaman->nama_tanaman,
                    'alasan' => 'Data kebutuhan agronomi belum lengkap.',
                ];
                continue;
            }

            $evaluasi = $this->evaluateSuitability($lahan, $tanaman, $cuaca);

            if (! in_array($evaluasi['status_kesesuaian'], ['Sesuai', 'Sesuai Bersyarat'], true)) {
                $kandidatDilewati[] = [
                    'tanaman_id' => $tanaman->id,
                    'nama_tanaman' => $tanaman->nama_tanaman,
                    'alasan' => 'Hasil evaluasi lahan: '.$evaluasi['status_kesesuaian'].'.',
                ];
                continue;
            }

            $alternatif[] = [
                'tanaman_id' => $tanaman->id,
                'nama_tanaman' => $tanaman->nama_tanaman,
                'nama_varietas' => $tanaman->nama_varietas,
                'status_kesesuaian' => $evaluasi['status_kesesuaian'],
                'total_stok_benih' => (float) $grupBenih->sum('jumlah_stok'),
                'satuan' => $benihUtama->satuan,
                'aset_benih_id' => $benihUtama->id,
                'faktor_pendukung' => $evaluasi['faktor_pendukung'],
                'faktor_pembatas' => $evaluasi['faktor_pembatas'],
                'sumber_agronomi' => $evaluasi['sumber']['agronomi'] ?? null,
            ];
        }

        usort($alternatif, function (array $a, array $b) {
            $rank = ['Sesuai' => 0, 'Sesuai Bersyarat' => 1];

            return ($rank[$a['status_kesesuaian']] ?? 9) <=> ($rank[$b['status_kesesuaian']] ?? 9);
        });

        return [
            'ok' => true,
            'lahan_id' => $lahan->id,
            'diambil_pada' => now()->toIso8601String(),
            'jumlah_alternatif' => count($alternatif),
            'alternatif' => $alternatif,
            'kandidat_dilewati' => $kandidatDilewati,
            'pesan' => $alternatif === []
                ? 'Belum ada alternatif tanaman yang cukup didukung data agronomi lengkap dan stok benih tersedia.'
                : 'Ditemukan alternatif tanaman berdasarkan stok aset benih aktif dan data agronomi terstruktur.',
        ];
    }

    /**
     * Tool 9: simpan_rekomendasi
     * Selalu memaksa status = 'menunggu_persetujuan' (aturan MT-11 / AC-11).
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function simpanRekomendasi(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'lahan_id' => ['required', 'integer', 'min:1'],
            'tanaman_id' => ['required', 'integer', 'min:1'],
            'status_kesesuaian' => ['required', 'string', 'in:Sesuai,Sesuai Bersyarat,Tidak Sesuai,Data Tidak Lengkap'],
            'periode_disarankan' => ['nullable', 'string', 'max:2000'],
            'hasil_analisis' => ['nullable', 'array'],
            'faktor_pendukung' => ['nullable', 'array'],
            'faktor_pembatas' => ['nullable', 'array'],
            'alternatif' => ['nullable', 'array'],
            'risiko' => ['nullable', 'array'],
            'keterbatasan' => ['required', 'string', 'max:4000'],
            'bukti_sumber' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $lahan = Lahan::query()
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['lahan_id']);

        if (! $lahan) {
            return [
                'ok' => false,
                'pesan' => 'Lahan tidak ditemukan pada usaha ini.',
            ];
        }

        $tanaman = ReferensiTanaman::query()->find((int) $args['tanaman_id']);

        if (! $tanaman) {
            return [
                'ok' => false,
                'pesan' => 'Referensi tanaman tidak ditemukan.',
            ];
        }

        /** @var Rekomendasi $rekomendasi */
        $rekomendasi = DB::transaction(function () use ($args, $context, $lahan, $tanaman) {
            $rekomendasi = Rekomendasi::query()->create([
                'usaha_id' => $context->usahaId,
                'lahan_id' => $lahan->id,
                'tanaman_id' => $tanaman->id,
                'eksekusi_agen_id' => $context->eksekusiId,
                'diminta_oleh' => $context->penggunaId,
                'status_kesesuaian' => (string) $args['status_kesesuaian'],
                'periode_disarankan' => $args['periode_disarankan'] ?? null,
                'hasil_analisis' => $args['hasil_analisis'] ?? [],
                'faktor_pendukung' => $args['faktor_pendukung'] ?? [],
                'faktor_pembatas' => $args['faktor_pembatas'] ?? [],
                'alternatif' => $args['alternatif'] ?? [],
                'risiko' => $args['risiko'] ?? [],
                'keterbatasan' => (string) $args['keterbatasan'],
                // Wajib menunggu persetujuan Owner (MT-11 / FR-12 / AC-11).
                'status' => 'menunggu_persetujuan',
            ]);

            $buktiList = $args['bukti_sumber'] ?? [];

            if (is_array($buktiList)) {
                foreach ($buktiList as $bukti) {
                    if (! is_array($bukti)) {
                        continue;
                    }

                    $jenis = mb_substr((string) ($bukti['jenis_sumber'] ?? 'sistem'), 0, 50);
                    $nama = mb_substr((string) ($bukti['nama_sumber'] ?? 'Data Internal MANGSATECH'), 0, 255);

                    BuktiRekomendasi::query()->create([
                        'rekomendasi_id' => $rekomendasi->id,
                        'jenis_sumber' => $jenis,
                        'nama_sumber' => $nama,
                        'versi_sumber' => isset($bukti['versi_sumber'])
                            ? mb_substr((string) $bukti['versi_sumber'], 0, 100)
                            : null,
                        'url_sumber' => isset($bukti['url_sumber']) ? (string) $bukti['url_sumber'] : null,
                        'data_bukti' => is_array($bukti['data_bukti'] ?? null) ? $bukti['data_bukti'] : [],
                        'diambil_pada' => $this->parseTimestamp($bukti['diambil_pada'] ?? null),
                    ]);
                }
            }

            return $rekomendasi;
        });

        return [
            'ok' => true,
            'rekomendasi_id' => $rekomendasi->id,
            'status' => $rekomendasi->status,
            'status_kesesuaian' => $rekomendasi->status_kesesuaian,
            'pesan' => 'Rekomendasi tersimpan dengan status menunggu_persetujuan Owner.',
        ];
    }

    /**
     * Tool 10: buat_rencana_budidaya
     * Aturan Approval MT-11 (FR-13 / AC-12):
     * Backend menolak pembuatan rencana jika rekomendasi belum berstatus 'disetujui'.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function buatRencanaBudidaya(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'rekomendasi_id' => ['required', 'integer', 'min:1'],
            'aset_benih_id' => ['nullable', 'integer', 'min:1'],
            'nama_rencana' => ['required', 'string', 'max:150'],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'target_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'deskripsi' => ['nullable', 'string', 'max:4000'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $rekomendasi = Rekomendasi::query()
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['rekomendasi_id']);

        if (! $rekomendasi) {
            return [
                'ok' => false,
                'pesan' => 'Rekomendasi tidak ditemukan pada usaha ini.',
            ];
        }

        if ($rekomendasi->status !== 'disetujui') {
            return [
                'ok' => false,
                'pesan' => "Rekomendasi belum disetujui Owner (status saat ini: {$rekomendasi->status}). Rencana budidaya tidak dapat dibuat sebelum disetujui.",
            ];
        }

        $asetBenihId = null;

        if (isset($args['aset_benih_id'])) {
            $benih = AsetBenih::query()
                ->where('usaha_id', $context->usahaId)
                ->find((int) $args['aset_benih_id']);

            if (! $benih) {
                return [
                    'ok' => false,
                    'pesan' => 'Aset benih tidak ditemukan pada usaha ini.',
                ];
            }

            $asetBenihId = $benih->id;
        }

        $rencana = RencanaBudidaya::query()->create([
            'usaha_id' => $context->usahaId,
            'rekomendasi_id' => $rekomendasi->id,
            'lahan_id' => $rekomendasi->lahan_id,
            'tanaman_id' => $rekomendasi->tanaman_id,
            'aset_benih_id' => $asetBenihId,
            'nama_rencana' => (string) $args['nama_rencana'],
            'tanggal_mulai' => (string) $args['tanggal_mulai'],
            'target_selesai' => $args['target_selesai'] ?? null,
            'deskripsi' => $args['deskripsi'] ?? null,
            'status' => 'aktif',
        ]);

        return [
            'ok' => true,
            'rencana_id' => $rencana->id,
            'status' => $rencana->status,
            'pesan' => 'Rencana budidaya berhasil dibuat dari rekomendasi yang telah disetujui.',
        ];
    }

    /**
     * Tool 11: buat_jadwal_kegiatan
     * Memverifikasi kepemilikan rencana dan status persetujuan rekomendasi induk.
     *
     * @param  array<string, mixed>  $args
     * @return array<string, mixed>
     */
    private function buatJadwalKegiatan(array $args, AgentContext $context): array
    {
        $validator = Validator::make($args, [
            'rencana_id' => ['required', 'integer', 'min:1'],
            'kegiatan' => ['required', 'array', 'min:1', 'max:30'],
            'kegiatan.*.nama_kegiatan' => ['required', 'string', 'max:150'],
            'kegiatan.*.deskripsi' => ['nullable', 'string', 'max:2000'],
            'kegiatan.*.tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'kegiatan.*.tanggal_selesai' => ['nullable', 'date_format:Y-m-d'],
            'kegiatan.*.catatan' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        $rencana = RencanaBudidaya::query()
            ->with('rekomendasi')
            ->where('usaha_id', $context->usahaId)
            ->find((int) $args['rencana_id']);

        if (! $rencana) {
            return [
                'ok' => false,
                'pesan' => 'Rencana budidaya tidak ditemukan pada usaha ini.',
            ];
        }

        if ($rencana->rekomendasi?->status !== 'disetujui') {
            return [
                'ok' => false,
                'pesan' => 'Jadwal kegiatan tidak dapat dibuat karena rekomendasi asal belum disetujui Owner.',
            ];
        }

        $createdIds = DB::transaction(function () use ($args, $rencana) {
            $ids = [];

            foreach ($args['kegiatan'] as $item) {
                $jadwal = JadwalBudidaya::query()->create([
                    'rencana_id' => $rencana->id,
                    'nama_kegiatan' => (string) $item['nama_kegiatan'],
                    'deskripsi' => $item['deskripsi'] ?? null,
                    'tanggal_mulai' => (string) $item['tanggal_mulai'],
                    'tanggal_selesai' => $item['tanggal_selesai'] ?? null,
                    'status' => 'terjadwal',
                    'catatan' => $item['catatan'] ?? null,
                ]);

                $ids[] = $jadwal->id;
            }

            return $ids;
        });

        return [
            'ok' => true,
            'rencana_id' => $rencana->id,
            'jumlah_jadwal' => count($createdIds),
            'jadwal_ids' => $createdIds,
            'pesan' => 'Rancangan jadwal kegiatan berhasil disimpan.',
        ];
    }

    /**
     * Mesin aturan agronomi deterministik (tanpa ambang karangan LLM).
     *
     * @return array<string, mixed>
     */
    private function evaluateSuitability(Lahan $lahan, ReferensiTanaman $tanaman, ?CatatanCuaca $cuaca): array
    {
        $kebutuhan = $tanaman->kebutuhanTanaman;

        if (! $this->hasAgronomyData($kebutuhan)) {
            return [
                'ok' => true,
                'lahan_id' => $lahan->id,
                'tanaman_id' => $tanaman->id,
                'nama_tanaman' => $tanaman->nama_tanaman,
                'status_kesesuaian' => 'Data Tidak Lengkap',
                'faktor_pendukung' => [],
                'faktor_pembatas' => ['Data kebutuhan agronomi tanaman belum tersedia/lengkap di database.'],
                'risiko' => ['Evaluasi tidak dapat diselesaikan tanpa referensi agronomi terstruktur.'],
                'sumber' => [
                    'lahan' => 'database.lahan',
                    'agronomi' => $tanaman->nama_sumber.' ('.$tanaman->versi_sumber.')',
                    'cuaca' => $cuaca?->nama_sumber ?? 'tidak_tersedia',
                ],
                'diambil_pada' => now()->toIso8601String(),
            ];
        }

        $pendukung = [];
        $pembatas = [];
        $risiko = [];
        $hardMismatch = false;
        $conditionalMismatch = false;

        // 1. Cek pH tanah terhadap ambang terstruktur.
        if ($lahan->ph_tanah !== null && $kebutuhan->ph_minimum !== null && $kebutuhan->ph_maksimum !== null) {
            $ph = (float) $lahan->ph_tanah;
            $phMin = (float) $kebutuhan->ph_minimum;
            $phMax = (float) $kebutuhan->ph_maksimum;

            if ($ph >= $phMin && $ph <= $phMax) {
                $pendukung[] = "pH tanah ({$ph}) berada dalam rentang optimal ({$phMin}-{$phMax}).";
            } else {
                $selisih = $ph < $phMin ? $phMin - $ph : $ph - $phMax;
                $pembatas[] = "pH tanah ({$ph}) di luar rentang ideal ({$phMin}-{$phMax}).";

                if ($selisih > 0.5) {
                    $hardMismatch = true;
                } else {
                    $conditionalMismatch = true;
                }
            }
        } else {
            $conditionalMismatch = true;
            $risiko[] = 'Nilai pH tanah atau rentang pH referensi belum lengkap.';
        }

        // 2. Cek jenis tanah (kecocokan kata kunci sederhana dari teks terstruktur).
        if (! empty($lahan->jenis_tanah) && ! empty($kebutuhan->kebutuhan_tanah)) {
            $jenis = mb_strtolower(trim($lahan->jenis_tanah));
            $reqTanah = mb_strtolower($kebutuhan->kebutuhan_tanah);

            if (str_contains($reqTanah, $jenis)) {
                $pendukung[] = "Jenis tanah ({$lahan->jenis_tanah}) cocok dengan kebutuhan tanaman ({$kebutuhan->kebutuhan_tanah}).";
            } else {
                $conditionalMismatch = true;
                $pembatas[] = "Jenis tanah ({$lahan->jenis_tanah}) perlu verifikasi terhadap kebutuhan ({$kebutuhan->kebutuhan_tanah}).";
            }
        }

        // 3. Cek ketersediaan sumber air.
        if (! empty($lahan->sumber_air) && ! empty($kebutuhan->kebutuhan_air)) {
            $pendukung[] = "Sumber air lahan tersedia ({$lahan->sumber_air}) untuk kebutuhan ({$kebutuhan->kebutuhan_air}).";
        } else {
            $conditionalMismatch = true;
            $risiko[] = 'Informasi sumber air lahan atau kebutuhan air tanaman belum lengkap.';
        }

        // 4. Cek suhu cuaca BMKG jika tersedia.
        if ($cuaca && $cuaca->suhu !== null && $kebutuhan->suhu_minimum !== null && $kebutuhan->suhu_maksimum !== null) {
            $suhu = (float) $cuaca->suhu;
            $suhuMin = (float) $kebutuhan->suhu_minimum;
            $suhuMax = (float) $kebutuhan->suhu_maksimum;

            if ($suhu >= $suhuMin && $suhu <= $suhuMax) {
                $pendukung[] = "Suhu cuaca ({$suhu}°C) berada dalam rentang tumbuh ({$suhuMin}-{$suhuMax}°C).";
            } else {
                $selisihSuhu = $suhu < $suhuMin ? $suhuMin - $suhu : $suhu - $suhuMax;
                $pembatas[] = "Suhu cuaca ({$suhu}°C) di luar rentang tumbuh ({$suhuMin}-{$suhuMax}°C).";

                if ($selisihSuhu > 4.0) {
                    $hardMismatch = true;
                } else {
                    $conditionalMismatch = true;
                }
            }
        } else {
            $risiko[] = 'Data suhu BMKG belum tersedia atau tidak lengkap; gunakan kehati-hatian ekstra.';
        }

        $status = match (true) {
            $hardMismatch => 'Tidak Sesuai',
            $conditionalMismatch => 'Sesuai Bersyarat',
            default => 'Sesuai',
        };

        return [
            'ok' => true,
            'lahan_id' => $lahan->id,
            'tanaman_id' => $tanaman->id,
            'nama_tanaman' => $tanaman->nama_tanaman,
            'status_kesesuaian' => $status,
            'faktor_pendukung' => $pendukung,
            'faktor_pembatas' => $pembatas,
            'risiko' => $risiko,
            'sumber' => [
                'lahan' => 'database.lahan',
                'agronomi' => $kebutuhan->nama_sumber.' ('.$kebutuhan->versi_sumber.')',
                'cuaca' => $cuaca
                    ? $cuaca->nama_sumber.' ('.($cuaca->diambil_pada?->toIso8601String() ?? 'tanpa timestamp').')'
                    : 'tidak_tersedia',
            ],
            'diambil_pada' => now()->toIso8601String(),
        ];
    }

    private function hasAgronomyData(?KebutuhanTanaman $kebutuhan): bool
    {
        return $kebutuhan !== null
            && $kebutuhan->ph_minimum !== null
            && $kebutuhan->ph_maksimum !== null
            && ! empty($kebutuhan->nama_sumber)
            && ! empty($kebutuhan->versi_sumber);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatLahan(Lahan $lahan): array
    {
        return [
            'id' => $lahan->id,
            'nama_lahan' => $lahan->nama_lahan,
            'lokasi' => $lahan->lokasi,
            'lintang' => $lahan->lintang !== null ? (float) $lahan->lintang : null,
            'bujur' => $lahan->bujur !== null ? (float) $lahan->bujur : null,
            'luas_lahan' => $lahan->luas_lahan !== null ? (float) $lahan->luas_lahan : null,
            'satuan_luas' => $lahan->satuan_luas,
            'jenis_tanah' => $lahan->jenis_tanah,
            'ph_tanah' => $lahan->ph_tanah !== null ? (float) $lahan->ph_tanah : null,
            'kelembapan_tanah' => $lahan->kelembapan_tanah !== null ? (float) $lahan->kelembapan_tanah : null,
            'sumber_air' => $lahan->sumber_air,
            'catatan' => $lahan->catatan,
            'status' => $lahan->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTanaman(ReferensiTanaman $tanaman): array
    {
        $kebutuhan = $tanaman->kebutuhanTanaman;

        return [
            'id' => $tanaman->id,
            'nama_tanaman' => $tanaman->nama_tanaman,
            'nama_varietas' => $tanaman->nama_varietas,
            'nama_ilmiah' => $tanaman->nama_ilmiah,
            'deskripsi' => $tanaman->deskripsi,
            'nama_sumber' => $tanaman->nama_sumber,
            'versi_sumber' => $tanaman->versi_sumber,
            'url_sumber' => $tanaman->url_sumber,
            'data_agronomi_lengkap' => $this->hasAgronomyData($kebutuhan),
            'kebutuhan_tanaman' => $kebutuhan ? [
                'ph_minimum' => $kebutuhan->ph_minimum !== null ? (float) $kebutuhan->ph_minimum : null,
                'ph_maksimum' => $kebutuhan->ph_maksimum !== null ? (float) $kebutuhan->ph_maksimum : null,
                'kebutuhan_tanah' => $kebutuhan->kebutuhan_tanah,
                'kebutuhan_air' => $kebutuhan->kebutuhan_air,
                'suhu_minimum' => $kebutuhan->suhu_minimum !== null ? (float) $kebutuhan->suhu_minimum : null,
                'suhu_maksimum' => $kebutuhan->suhu_maksimum !== null ? (float) $kebutuhan->suhu_maksimum : null,
                'kebutuhan_curah_hujan' => $kebutuhan->kebutuhan_curah_hujan,
                'lama_tumbuh_hari' => $kebutuhan->lama_tumbuh_hari,
                'nama_sumber' => $kebutuhan->nama_sumber,
                'versi_sumber' => $kebutuhan->versi_sumber,
            ] : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $properties
     * @param  list<string>  $required
     * @return array<string, mixed>
     */
    private function makeSchema(string $name, string $description, array $properties, array $required): array
    {
        return [
            'type' => 'function',
            'function' => [
                'name' => $name,
                'description' => $description,
                'parameters' => [
                    'type' => 'object',
                    'properties' => $properties === [] ? (object) [] : $properties,
                    'required' => $required,
                    'additionalProperties' => false,
                ],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validationError(string $message): array
    {
        return [
            'ok' => false,
            'pesan' => 'Validasi parameter gagal: '.$message,
        ];
    }

    private function parseTimestamp(mixed $value): ?Carbon
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            return null;
        }
    }
}
