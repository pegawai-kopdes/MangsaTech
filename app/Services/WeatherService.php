<?php

namespace App\Services;

use App\Models\CatatanCuaca;
use App\Models\Lahan;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class WeatherService
{
    /** @return array{status: string, pesan: ?string, data: ?CatatanCuaca} */
    public function ambil(Lahan $lahan): array
    {
        if ($lahan->lintang === null || $lahan->bujur === null) {
            return $this->terakhir($lahan, 'koordinat lahan belum lengkap');
        }

        try {
            $respons = Http::timeout(10)->retry(2, 500)
                ->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => $lahan->lintang,
                    'longitude' => $lahan->bujur,
                    'current' => 'temperature_2m,relative_humidity_2m,precipitation,wind_speed_10m',
                    'timezone' => 'UTC',
                ]);
        } catch (ConnectionException|RequestException) {
            return $this->terakhir($lahan);
        }

        $mentah = $respons->json();
        $cuaca = $mentah['current'] ?? null;
        if (! $respons->successful() || ! is_array($cuaca) || Validator::make($cuaca, [
            'time' => ['required', 'date_format:Y-m-d\TH:i'],
            'temperature_2m' => ['required', 'numeric', 'between:-999.99,999.99'],
            'relative_humidity_2m' => ['required', 'numeric', 'between:0,100'],
            'precipitation' => ['required', 'numeric', 'between:0,999999.99'],
            'wind_speed_10m' => ['required', 'numeric', 'between:0,999999.99'],
        ])->fails()) {
            return $this->terakhir($lahan);
        }

        $catatan = $lahan->catatanCuaca()->create([
            'nama_sumber' => 'Open-Meteo',
            'jenis_data' => 'prakiraan',
            'diprakirakan_pada' => Carbon::parse($cuaca['time'], 'UTC')->setTimezone(config('app.timezone')),
            'suhu' => $cuaca['temperature_2m'],
            'kelembapan_udara' => $cuaca['relative_humidity_2m'],
            'curah_hujan' => $cuaca['precipitation'],
            'kecepatan_angin' => $cuaca['wind_speed_10m'],
            'data_mentah' => $mentah,
            'diambil_pada' => now(),
        ]);

        return ['status' => 'fresh', 'pesan' => null, 'data' => $catatan];
    }

    private function terakhir(Lahan $lahan, string $alasan = 'layanan cuaca tidak tersedia'): array
    {
        $catatan = $lahan->catatanCuaca()->latest('diambil_pada')->latest('id')->first();

        return [
            'status' => $catatan ? 'stale' : 'unavailable',
            'pesan' => $catatan ? "Data terakhir ($alasan)" : "Belum ada data cuaca ($alasan)",
            'data' => $catatan,
        ];
    }
}
