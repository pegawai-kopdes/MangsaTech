<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsetBenihRequest;
use App\Models\AsetBenih;
use App\Models\ReferensiTanaman;
use App\Models\Usaha;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class AsetBenihController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'daftarAsetBenih' => AsetBenih::orderBy('nama_benih')->orderBy('id')->get(),
            'referensi_tanaman' => ReferensiTanaman::untukBenih()
                ->orderBy('nama_tanaman')->orderBy('nama_varietas')
                ->get(['id', 'nama_tanaman', 'nama_varietas']),
        ]);
    }

    public function show(int $aset_benih): Response
    {
        return Inertia::render('Dashboard', [
            'asetBenih' => AsetBenih::with('referensiTanaman:id,nama_tanaman,nama_varietas')
                ->findOrFail($aset_benih),
        ]);
    }

    public function store(AsetBenihRequest $request): RedirectResponse
    {
        Usaha::firstOrFail()->asetBenih()->create($request->dataBenih());

        return to_route('aset-benih.index');
    }

    public function update(AsetBenihRequest $request, int $aset_benih): RedirectResponse
    {
        AsetBenih::findOrFail($aset_benih)->update($request->dataBenih());

        return to_route('aset-benih.index');
    }

    public function destroy(int $aset_benih): RedirectResponse
    {
        AsetBenih::findOrFail($aset_benih)->delete();

        return to_route('aset-benih.index');
    }
}
