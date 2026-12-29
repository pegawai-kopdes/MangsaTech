<?php

namespace Database\Seeders;

use App\Models\ReferensiTanaman;
use Illuminate\Database\Seeder;

class TanamanSeeder extends Seeder
{
    public function run(): void
    {
        $padi = ReferensiTanaman::updateOrCreate([
            'nama_tanaman' => 'Padi',
            'nama_varietas' => 'Inpari 32 HDB',
        ], [
            'nama_ilmiah' => 'Oryza sativa',
            'deskripsi' => 'Padi sawah dataran rendah hingga 600 mdpl. Profil kebutuhan untuk sawah irigasi.',
            'nama_sumber' => 'Kementan, Deskripsi Varietas Unggul Baru Padi',
            'versi_sumber' => '2023',
            'url_sumber' => 'https://padi.brmp.pertanian.go.id/storage/assets/uploads/informasi_publik/1ij9caMIZPCLcPgFpBdMTydoxqfEJqvNOYtQg1aD.pdf#page=46',
            'aktif' => true,
        ]);

        // Kriteria S1 untuk sawah irigasi. Umur dihitung sejak sebar, bukan sejak pindah tanam.
        $padi->kebutuhanTanaman()->updateOrCreate([], [
            'ph_minimum' => 5.5,
            'ph_maksimum' => 7.0,
            'kebutuhan_tanah' => 'Tanah bertekstur halus atau agak halus.',
            'kebutuhan_air' => 'Irigasi. Estimasi evapotranspirasi padi 450–700 mm per musim tumbuh, di luar kehilangan air di sawah.',
            'suhu_minimum' => 24,
            'suhu_maksimum' => 29,
            'kebutuhan_curah_hujan' => 'Curah hujan tidak menjadi faktor pembatas bila irigasi mencukupi.',
            'lama_tumbuh_hari' => 120,
            'nama_sumber' => 'Permentan 79 Tabel 1, BBP2TP Teknologi Budidaya Padi, FAO Irrigation Water Needs Bab 2, Kementan Deskripsi Varietas Unggul Baru Padi',
            'versi_sumber' => 'Permentan 2013, BBP2TP 2008, FAO 1986, Kementan 2023',
        ]);
    }
}
