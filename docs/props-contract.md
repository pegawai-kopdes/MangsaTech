# Kontrak Props MANGSATECH (Backend ↔ UI)

Dokumen ini menjadi acuan nama field antara controller Laravel (Inertia::render)
dan komponen React/JSX di `resources/js/`. Simpan satu file mock per layar di
`resources/js/Mocks/` (atau `resources/js/mocks/`) dengan bentuk yang sama persis.

## 1. Aturan Umum
- **Status tugas**: hanya 3 nilai persis: `Belum Dikerjakan` | `Sedang Dikerjakan` | `Selesai`.
- **Tanggal**: selalu string `YYYY-MM-DD` (atau ISO 8601 untuk timestamp seperti `dibuat_pada`).
- **Keterlambatan (`terlambat`)**: field turunan di sisi UI/query (bukan sumber kebenaran terpisah).
- **Isolasi & otorisasi**: data mengikuti `usaha_id` dan aturan peran/policy (`403` ditangani dengan halaman/pesan ramah).
- **Aturan file**: UI tidak membuat file migrasi atau mengubah `routes/web.php` tanpa koordinasi tim.

## 2. Kontrak Entitas Inti (Referensi Dokumen 04)

### `tugas`
```json
{
  "id": 12,
  "nama_tugas": "Siram persemaian Blok 2",
  "deskripsi": "...",
  "tanggal_mulai": "2026-12-17",
  "tenggat": "2026-12-18",
  "status": "Sedang Dikerjakan",
  "catatan": null,
  "ditugaskan_kepada": {
    "id": 5,
    "nama": "Budi Santoso"
  },
  "rencana": {
    "id": 3,
    "nama_rencana": "Padi musim tanam Januari"
  },
  "terlambat": false
}