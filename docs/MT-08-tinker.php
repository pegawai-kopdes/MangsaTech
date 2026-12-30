<?php

use App\Models\CatatanCuaca;
use App\Models\Lahan;
use App\Models\ReferensiTanaman;
use App\Services\AgronomyRuleService;
use App\Services\PranataMangsaService;

// Contoh wireframe dan simulasi satu interval cuaca. Tidak disimpan.
$lahan = new Lahan([
    'nama_lahan' => 'Lahan A',
    'luas_lahan' => 0.5,
    'jenis_tanah' => 'Lempung',
    'ph_tanah' => 6.2,
    'kelembapan_tanah' => 48,
    'sumber_air' => 'Irigasi',
]);
$cuaca = new CatatanCuaca(['suhu' => 27, 'curah_hujan' => 2]);
$padi = ReferensiTanaman::untukBenih()->where('nama_tanaman', 'Padi')
    ->where('nama_varietas', 'Inpari 32 HDB')->sole();
$periode = app(PranataMangsaService::class)->aktif('Jawa');
$aturan = app(AgronomyRuleService::class);
$hasil = $aturan->evaluasi($lahan, $padi->kebutuhanTanaman, $cuaca);
$hasil['waktu_tanam'] = $aturan->evaluasiWaktuTanam($periode, $cuaca->curah_hujan);

echo json_encode($hasil, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR).PHP_EOL;
