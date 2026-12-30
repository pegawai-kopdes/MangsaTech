import React, { useMemo, useState } from 'react';

function warnaKejadian(item) {
  if (item.terlambat && item.status !== 'Selesai') {
    return 'border-[#B42318] bg-[#FCE9E7] text-[#B42318]';
  }
  if (item.status === 'Selesai') {
    return 'border-[#1F5C3B] bg-[#E8F1EB] text-[#1F5C3B]';
  }
  if (item.status === 'Sedang Dikerjakan') {
    return 'border-[#1D5FA8] bg-[#E5EEF9] text-[#1D5FA8]';
  }
  return 'border-[#E2DDCF] bg-[#ECEDEA] text-[#56635B]';
}

export default function KalenderPertanian({ kejadian = [] }) {
  const [mode, setMode] = useState('Bulan'); // Bulan | Minggu | Daftar
  const [pekerjaFilter, setPekerjaFilter] = useState('ALL');
  const [rencanaFilter, setRencanaFilter] = useState('ALL');

  const daftarPekerja = useMemo(
    () => [...new Set(kejadian.map((k) => k.pekerja).filter(Boolean))],
    [kejadian]
  );
  const daftarRencana = useMemo(
    () => [...new Set(kejadian.map((k) => k.rencana).filter(Boolean))],
    [kejadian]
  );

  const hasilFilter = useMemo(
    () =>
      kejadian.filter((k) => {
        const cocokPekerja = pekerjaFilter === 'ALL' || k.pekerja === pekerjaFilter;
        const cocokRencana = rencanaFilter === 'ALL' || k.rencana === rencanaFilter;
        return cocokPekerja && cocokRencana;
      }),
    [kejadian, pekerjaFilter, rencanaFilter]
  );

  return (
    <div className="space-y-4 rounded-2xl border border-[#E2DDCF] bg-white p-5">
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div className="flex gap-2">
          {['Bulan', 'Minggu', 'Daftar'].map((m) => (
            <button
              key={m}
              type="button"
              onClick={() => setMode(m)}
              className={`min-h-[40px] rounded-full px-4 text-sm font-semibold ${
                mode === m ? 'bg-[#E8F1EB] text-[#1F5C3B]' : 'text-[#56635B]'
              }`}
            >
              {m}
            </button>
          ))}
        </div>

        <div className="flex flex-wrap gap-2">
          <select
            value={pekerjaFilter}
            onChange={(e) => setPekerjaFilter(e.target.value)}
            className="min-h-[40px] rounded-xl border border-[#E2DDCF] bg-white px-3 text-sm"
          >
            <option value="ALL">Semua Worker</option>
            {daftarPekerja.map((p) => (
              <option key={p} value={p}>
                {p}
              </option>
            ))}
          </select>

          <select
            value={rencanaFilter}
            onChange={(e) => setRencanaFilter(e.target.value)}
            className="min-h-[40px] rounded-xl border border-[#E2DDCF] bg-white px-3 text-sm"
          >
            <option value="ALL">Semua Rencana</option>
            {daftarRencana.map((r) => (
              <option key={r} value={r}>
                {r}
              </option>
            ))}
          </select>
        </div>
      </div>

      <div className="flex flex-wrap gap-4 text-xs text-[#56635B]">
        <span>● Biru: sedang</span>
        <span>● Abu: belum</span>
        <span>● Hijau: selesai</span>
        <span>● Merah: terlambat</span>
      </div>

      {hasilFilter.length === 0 ? (
        <div className="rounded-xl border border-dashed border-[#E2DDCF] p-6 text-center text-sm text-[#56635B]">
          Tidak ada jadwal sesuai filter yang dipilih.
        </div>
      ) : mode === 'Daftar' ? (
        <ul className="divide-y divide-[#E2DDCF]">
          {hasilFilter.map((item) => (
            <li key={item.id} className="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
              <div>
                <strong>{item.judul}</strong>
                <span className="ml-2 text-[#56635B]">
                  {item.pekerja} · {item.mulai} s/d {item.selesai}
                </span>
              </div>
              <span
                className={`rounded-full border px-3 py-1 text-xs font-semibold ${warnaKejadian(item)}`}
              >
                {item.terlambat && item.status !== 'Selesai' ? 'Terlambat' : item.status}
              </span>
            </li>
          ))}
        </ul>
      ) : (
        <div className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
          {hasilFilter.map((item) => (
            <div key={item.id} className={`rounded-xl border p-3 text-sm ${warnaKejadian(item)}`}>
              <div className="text-xs opacity-80">
                {mode} · {item.mulai}
              </div>
              <div className="mt-1 font-bold">{item.judul}</div>
              <div className="mt-1 text-xs">
                {item.pekerja} · {item.rencana || 'Umum'}
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}