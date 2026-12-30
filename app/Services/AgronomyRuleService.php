<?php

namespace App\Services;

use App\Models\CatatanCuaca;
use App\Models\KebutuhanTanaman;
use App\Models\Lahan;
use App\Models\PeriodePranataMangsa;
use InvalidArgumentException;

class AgronomyRuleService
{
    /**
     * @param  array{min: float, max: float}|null  $kelembapan  Rentang persen dari acuan varietas bila tersedia.
     * @return array{kategori: string, faktor_pendukung: list<string>, faktor_pembatas: list<string>}
     */
    public function evaluasi(
        Lahan $lahan,
        KebutuhanTanaman $kebutuhan,
        ?CatatanCuaca $cuaca = null,
        ?array $kelembapan = null,
    ): array {
        if ($kelembapan !== null && (! isset($kelembapan['min'], $kelembapan['max'])
            || ! is_numeric($kelembapan['min']) || ! is_numeric($kelembapan['max'])
            || $kelembapan['min'] < 0 || $kelembapan['max'] > 100 || $kelembapan['min'] > $kelembapan['max'])) {
            throw new InvalidArgumentException('Rentang kelembapan harus berurutan dalam 0–100%.');
        }

        $pendukung = $pembatas = [];
        $tidakCocok = 0;
        $faktor = function (?bool $sesuai, string $pesan) use (&$pendukung, &$pembatas, &$tidakCocok) {
            if ($sesuai) {
                $pendukung[] = $pesan;
            } elseif ($sesuai === false) {
                $pembatas[] = $pesan;
                $tidakCocok++;
            } else {
                $pembatas[] = "$pesan Belum dapat dinilai.";
            }
        };

        $rentang = [
            ['pH tanah', $lahan->ph_tanah, $kebutuhan->ph_minimum, $kebutuhan->ph_maksimum, ''],
            ['Suhu cuaca', $cuaca?->suhu, $kebutuhan->suhu_minimum, $kebutuhan->suhu_maksimum, ' °C'],
            ['Kelembapan tanah', $lahan->kelembapan_tanah, $kelembapan['min'] ?? null, $kelembapan['max'] ?? null, '%'],
        ];

        foreach ($rentang as [$nama, $nilai, $min, $max, $unit]) {
            if ($nilai === null) {
                $faktor(null, "$nama tidak tersedia.");
            } elseif ($min === null || $max === null) {
                $faktor(null, "$nama $nilai$unit belum memiliki rentang acuan.");
            } else {
                $cocok = $nilai >= $min && $nilai <= $max;
                $posisi = $cocok ? 'dalam' : 'di luar';
                $faktor($cocok, "$nama $nilai$unit $posisi rentang {$min}–{$max}$unit.");
            }
        }

        $tanah = $this->normalisasi($lahan->jenis_tanah);
        $acuan = $this->normalisasi($kebutuhan->kebutuhan_tanah);
        $tekstur = match ($tanah) {
            'liat', 'tanah liat' => 'halus',
            'lempung berliat' => 'agak halus',
            'pasir', 'berpasir' => 'kasar',
            default => $tanah,
        };
        $cocok = match (true) {
            $tanah === '' || $acuan === '' => null,
            $tanah === $acuan => true,
            $acuan === 'tanah bertekstur halus atau agak halus' => match ($tekstur) {
                'halus', 'agak halus' => true,
                'sedang', 'agak kasar', 'kasar' => false,
                default => null,
            },
            default => null,
        };
        $faktor($cocok, 'Jenis tanah '.($tanah ?: 'belum diisi').', kebutuhan '.($acuan ?: 'belum tersedia').'.');

        $air = $this->normalisasi($lahan->sumber_air);
        $syarat = $this->normalisasi(explode('.', (string) $kebutuhan->kebutuhan_air)[0]);
        $cocok = match (true) {
            $air === '' || $syarat === '' => null,
            $air === $syarat => true,
            $syarat === 'irigasi' && in_array($air, ['tadah hujan', 'tanpa irigasi', 'tidak ada'], true) => false,
            default => null,
        };
        $faktor($cocok, 'Sumber air '.($air ?: 'belum diisi').', kebutuhan '.($syarat ?: 'belum tersedia').'.');

        $hujan = $cuaca?->curah_hujan;
        $aturan = $kebutuhan->kebutuhan_curah_hujan;
        if ($hujan === null) {
            $faktor(null, 'Prakiraan curah hujan tidak tersedia.');
        } elseif ($aturan === 'Curah hujan tidak menjadi faktor pembatas bila irigasi mencukupi.' && $air === 'irigasi') {
            $faktor(true, "Hujan $hujan mm per interval. $aturan");
        } else {
            $faktor(null, "Hujan $hujan mm per interval. ".($aturan ?: 'Acuan hujan belum tersedia.'));
        }

        return [
            'kategori' => match (true) {
                $tidakCocok >= 2 => 'Tidak Sesuai',
                $pembatas !== [] => 'Kurang Sesuai',
                default => 'Sesuai',
            },
            'faktor_pendukung' => $pendukung,
            'faktor_pembatas' => $pembatas,
        ];
    }

    public function evaluasiWaktuTanam(?PeriodePranataMangsa $periode, ?float $hujanMm): array
    {
        if ($hujanMm !== null && (! is_finite($hujanMm) || $hujanMm < 0)) {
            throw new InvalidArgumentException('Curah hujan tidak valid.');
        }

        $jawa = $periode?->nama_wilayah === 'Jawa';
        $pesan = match (true) {
            ! $periode || $hujanMm === null => 'Data periode atau prakiraan belum lengkap. Verifikasi sebelum menentukan waktu tanam.',
            $jawa && in_array($periode->nomor_urut, [7, 8], true) && $hujanMm > 0 => 'Ada prakiraan hujan pada periode berisiko banjir. Periksa drainase dan genangan sebelum tanam.',
            $jawa && in_array($periode->nomor_urut, [2, 3, 4], true) && $hujanMm == 0 => 'Air berpotensi terbatas dan interval ini tanpa hujan. Pastikan pasokan air sebelum tanam.',
            $hujanMm == 0 => 'Tidak ada hujan pada interval ini. Periksa ketersediaan air dan prakiraan berikutnya.',
            default => 'Ada prakiraan hujan. Periksa kondisi lahan dan prakiraan lanjutan sebelum tanam.',
        };

        return [
            'mangsa' => $periode?->nama_mangsa,
            'konteks' => $periode?->konteks_pertanian,
            'curah_hujan_mm_per_interval' => $hujanMm,
            'pertimbangan' => $pesan,
        ];
    }

    private function normalisasi(?string $teks): string
    {
        return strtolower(rtrim(trim((string) $teks), '.'));
    }
}
