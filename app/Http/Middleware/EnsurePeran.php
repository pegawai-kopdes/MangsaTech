<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePeran
{
    public function handle(Request $request, Closure $next, string $peran): Response
    {
        $anggota = $request->user()?->keanggotaanAktif();
        abort_unless($anggota && $anggota->peran === $peran, 403);

        return $next($request);
    }
}
