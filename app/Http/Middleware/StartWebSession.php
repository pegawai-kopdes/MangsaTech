<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

class StartWebSession extends StartSession
{
    protected function storeCurrentUrl(Request $request, $session): void
    {
        // Driver sesi database juga menyimpan URL sebelumnya, termasuk token di path.
        if (! $request->routeIs('undangan.show')) {
            parent::storeCurrentUrl($request, $session);
        }
    }
}
