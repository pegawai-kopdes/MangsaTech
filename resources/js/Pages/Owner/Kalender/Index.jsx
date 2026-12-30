import React from 'react';
import KalenderPertanian from '@/Components/Owner/KalenderPertanian';
import { kejadianKalenderMock } from '@/Mocks/kalenderPertanianMock';

export default function Index({ kejadian_kalender, useMockFallback = import.meta.env.DEV }) {
  const data = kejadian_kalender ?? (useMockFallback ? kejadianKalenderMock : []);

  return (
    <div className="min-h-screen bg-[#F5F2EA] p-6 text-[#1C2A22]">
      <div className="mx-auto max-w-6xl space-y-4">
        <div>
          <h1 className="text-2xl font-extrabold">Kalender Pertanian</h1>
          <p className="text-sm text-[#56635B]">Jadwal budidaya dan tugas seluruh Worker.</p>
        </div>
        <KalenderPertanian kejadian={data} />
      </div>
    </div>
  );
}