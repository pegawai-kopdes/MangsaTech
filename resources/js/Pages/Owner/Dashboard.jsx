import React from 'react';
import { ownerDashboardMock } from '@/Mocks/ownerDashboardMock';

function statusChipStyle(item) {
  if (item.terlambat && item.status !== 'Selesai') {
    return 'bg-[#FCE9E7] text-[#B42318]';
  }
  if (item.status === 'Sedang Dikerjakan') {
    return 'bg-[#E5EEF9] text-[#1D5FA8]';
  }
  if (item.status === 'Selesai') {
    return 'bg-[#E8F1EB] text-[#1F5C3B]';
  }
  return 'bg-[#ECEDEA] text-[#56635B]';
}

export default function Dashboard({
  kpi,
  progres_tim,
  cuaca,
  aktivitas_terbaru,
  useMockFallback = import.meta.env.DEV,
}) {
  const kpiData = kpi ?? (useMockFallback ? ownerDashboardMock.kpi : null);
  const timData = progres_tim ?? (useMockFallback ? ownerDashboardMock.progres_tim : []);
  const cuacaData = cuaca ?? (useMockFallback ? ownerDashboardMock.cuaca : null);
  const aktivitasData =
    aktivitas_terbaru ?? (useMockFallback ? ownerDashboardMock.aktivitas_terbaru : []);

  return (
    <div className="min-h-screen bg-[#F5F2EA] p-6 text-[#1C2A22]">
      <div className="mx-auto max-w-6xl space-y-6">
        <header className="flex flex-wrap items-end justify-between gap-4">
          <div>
            <h1 className="text-2xl font-extrabold">Halo, {ownerDashboardMock.usahaNama}</h1>
            <p className="text-sm text-[#56635B]">{ownerDashboardMock.tanggalLabel}</p>
          </div>
        </header>

        {kpiData ? (
          <section className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div className="rounded-2xl border border-[#E2DDCF] bg-white p-4">
              <span className="text-sm text-[#56635B]">Lahan aktif</span>
              <b className="mt-2 block text-3xl font-extrabold">{kpiData.lahan_aktif}</b>
            </div>
            <div className="rounded-2xl border border-[#E2DDCF] bg-white p-4">
              <span className="text-sm text-[#56635B]">Stok benih</span>
              <b className="mt-2 block text-3xl font-extrabold">{kpiData.stok_benih}</b>
            </div>
            <div className="rounded-2xl border border-[#E2DDCF] bg-white p-4">
              <span className="text-sm text-[#56635B]">Rekomendasi menunggu</span>
              <b className="mt-2 block text-3xl font-extrabold">{kpiData.rekomendasi_menunggu}</b>
            </div>
            <div className="rounded-2xl border border-[#E2DDCF] bg-white p-4">
              <span className="text-sm text-[#56635B]">Tugas terlambat</span>
              <b className="mt-2 block text-3xl font-extrabold text-[#B42318]">
                {kpiData.tugas_terlambat}
              </b>
            </div>
          </section>
        ) : (
          <div className="rounded-2xl border border-[#E2DDCF] bg-white p-6 text-sm text-[#56635B]">
            Data ringkasan KPI belum tersedia.
          </div>
        )}

        <section className="grid grid-cols-1 gap-4 lg:grid-cols-3">
          <div className="rounded-2xl border border-[#E2DDCF] bg-white p-5 lg:col-span-2">
            <h2 className="text-base font-bold">Progres tim hari ini</h2>
            {timData.length === 0 ? (
              <p className="mt-3 text-sm text-[#56635B]">Belum ada progres tugas hari ini.</p>
            ) : (
              <ul className="mt-3 divide-y divide-dashed divide-[#E2DDCF]">
                {timData.map((item) => (
                  <li key={item.id} className="flex items-center justify-between gap-3 py-3 text-sm">
                    <span>
                      <strong>{item.pekerja}</strong> · {item.judul}
                    </span>
                    <span
                      className={`rounded-full px-3 py-1 text-xs font-semibold ${statusChipStyle(item)}`}
                    >
                      {item.terlambat && item.status !== 'Selesai'
                        ? `Terlambat ${item.hari_terlambat ?? 1} hari`
                        : item.status}
                    </span>
                  </li>
                ))}
              </ul>
            )}
          </div>

          <div className="rounded-2xl border border-[#E2DDCF] bg-white p-5">
            <h2 className="text-base font-bold">Cuaca lahan</h2>
            {cuacaData ? (
              <div className="mt-3">
                <p className="text-3xl font-extrabold">{cuacaData.suhu}</p>
                <p className="mt-2 text-sm text-[#56635B]">{cuacaData.ringkasan}</p>
              </div>
            ) : (
              <p className="mt-3 text-sm text-[#56635B]">Data cuaca BMKG belum tersedia.</p>
            )}
          </div>
        </section>

        <section className="rounded-2xl border border-[#E2DDCF] bg-white p-5">
          <h2 className="text-base font-bold">Aktivitas terbaru</h2>
          {aktivitasData.length === 0 ? (
            <p className="mt-3 text-sm text-[#56635B]">Belum ada aktivitas terbaru.</p>
          ) : (
            <ul className="mt-3 divide-y divide-dashed divide-[#E2DDCF]">
              {aktivitasData.map((act) => (
                <li key={act.id} className="flex items-center justify-between gap-3 py-3 text-sm">
                  <span>{act.teks}</span>
                  <span className="text-[#56635B]">{act.waktu}</span>
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>
    </div>
  );
}