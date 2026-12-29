<?php

namespace Database\Seeders;

use App\Models\PeriodePranataMangsa;
use Illuminate\Database\Seeder;

class PranataMangsaSeeder extends Seeder
{
    public function run(): void
    {
        // MM-DD inklusif. Kapitu melintasi tahun dan 02-29 hanya cocok pada tahun kabisat.
        $periode = [
            1 => ['Kasa', '06-22', '08-01', 'Daun berguguran dan petani mulai menanam palawija.'],
            2 => ['Karo', '08-02', '08-24', 'Tanah mengering dan retak. Benih padi gaga mulai ditebar.'],
            3 => ['Katiga', '08-25', '09-17', 'Air sumur menipis saat tanaman merambat mulai tumbuh.'],
            4 => ['Kapat', '09-18', '10-12', 'Petani menyiangi padi gaga saat air masih terbatas.'],
            5 => ['Kalima', '10-13', '11-08', 'Hujan mulai mengisi sumber air dan pengolahan sawah dimulai.'],
            6 => ['Kanem', '11-09', '12-21', 'Vegetasi menghijau dan buah mangga serta rambutan mulai matang.'],
            7 => ['Kapitu', '12-22', '02-02', 'Masa tanam padi disertai hujan lebat dan risiko luapan sungai.'],
            8 => ['Kawolu', '02-03', '02-29', 'Padi mulai berbunga saat risiko banjir masih ada.'],
            9 => ['Kasanga', '03-01', '03-25', 'Bulir padi mulai menguning dan petani menyiapkan panen.'],
            10 => ['Kadasa', '03-26', '04-18', 'Panen padi dimulai saat tanah masih lembap.'],
            11 => ['Dhesta', '04-19', '05-11', 'Panen padi berlanjut. Burung pemakan biji aktif mencari pakan.'],
            12 => ['Saddha', '05-12', '06-21', 'Panen padi berakhir dan petani bersiap menghadapi musim kering.'],
        ];

        foreach ($periode as $nomor => [$nama, $awal, $akhir, $konteks]) {
            PeriodePranataMangsa::updateOrCreate([
                'nama_wilayah' => 'Jawa',
                'nomor_urut' => $nomor,
            ], [
                'nama_mangsa' => $nama,
                'acuan_awal' => $awal,
                'acuan_akhir' => $akhir,
                'konteks_pertanian' => $konteks,
                'nama_sumber' => 'BMKG, Almanak Indonesia dan BRIN, Pranata Mangsa dalam Tinjauan Sains',
                'versi_sumber' => 'BMKG 2025, BRIN revisi Juni 2023',
            ]);
        }
    }
}
