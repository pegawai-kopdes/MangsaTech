<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): Response
    {
        return Inertia::render('Auth/Register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'email' => 'required|string|lowercase|email|max:255|unique:'.User::class,
            'password' => ['required', 'string', 'confirmed', Rules\Password::defaults()],
            'nama_usaha' => 'required|string|max:150',
            'alamat' => 'nullable|string|max:1000',
            'deskripsi' => 'nullable|string|max:2000',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = User::create([
                'nama' => $data['nama'],
                'email' => $data['email'],
                'kata_sandi' => Hash::make($data['password']),
            ]);

            $usaha = $user->usahaDimiliki()->create([
                'nama_usaha' => $data['nama_usaha'],
                'alamat' => $data['alamat'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
            ]);

            $usaha->anggotaUsaha()->create([
                'pengguna_id' => $user->id,
                'peran' => 'pemilik',
                'status' => 'aktif',
                'bergabung_pada' => now(),
            ]);

            return $user;
        });

        event(new Registered($user));

        Auth::login($user);
        $request->session()->regenerate();

        return redirect(route('dashboard', absolute: false));
    }
}
