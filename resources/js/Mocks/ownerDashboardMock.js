export const ownerDashboardMock = {
  usahaNama: 'Tani Makmur Desa',
  tanggalLabel: 'Kamis, 17 Desember 2026',
  kpi: {
    lahan_aktif: 3,
    stok_benih: '12 kg',
    rekomendasi_menunggu: 1,
    tugas_terlambat: 2,
  },
  progres_tim: [
    {
      id: 1,
      pekerja: 'Budi',
      judul: 'Siram persemaian Blok 2',
      status: 'Sedang Dikerjakan',
      terlambat: false,
      hari_terlambat: 0,
    },
    {
      id: 2,
      pekerja: 'Siti',
      judul: 'Pupuk dasar',
      status: 'Belum Dikerjakan',
      terlambat: false,
      hari_terlambat: 0,
    },
    {
      id: 3,
      pekerja: 'Budi',
      judul: 'Cek irigasi',
      status: 'Belum Dikerjakan',
      terlambat: true,
      hari_terlambat: 2,
    },
  ],
  cuaca: {
    suhu: '26°C',
    ringkasan: 'Hujan ringan, BMKG 18 Des 08.00 WIB. Tunda penyemprotan.',
    diperbarui_pada: '2026-12-18T08:00:00+07:00',
  },
  aktivitas_terbaru: [
    { id: 1, teks: 'Rekomendasi Padi Lahan A menunggu persetujuan', waktu: '09.14' },
    { id: 2, teks: 'Budi menandai Olah tanah selesai', waktu: 'Kemarin' },
  ],
};