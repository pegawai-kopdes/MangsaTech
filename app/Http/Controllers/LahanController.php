<?php

namespace App\Http\Controllers;

use App\Http\Requests\LahanRequest;
use App\Models\Lahan;
use App\Models\Usaha;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class LahanController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'daftarLahan' => Lahan::orderBy('nama_lahan')->get(),
        ]);
    }

    public function show(int $lahan): Response
    {
        return Inertia::render('Dashboard', [
            'lahan' => Lahan::findOrFail($lahan),
        ]);
    }

    public function store(LahanRequest $request): RedirectResponse
    {
        Usaha::firstOrFail()->lahan()->create($request->validated());

        return to_route('lahan.index');
    }

    public function update(LahanRequest $request, int $lahan): RedirectResponse
    {
        Lahan::findOrFail($lahan)->update($request->validated());

        return to_route('lahan.index');
    }

    public function destroy(int $lahan): RedirectResponse
    {
        Lahan::findOrFail($lahan)->delete();

        return to_route('lahan.index');
    }
}
