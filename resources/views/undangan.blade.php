<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Undangan Pekerja | MANGSATECH</title>
    @vite('resources/css/app.css')
</head>
<body class="bg-gray-100 text-gray-900">
<main class="mx-auto mt-12 max-w-md rounded-lg bg-white p-6 shadow">
    @if ($problem)
        <h1 class="text-xl font-semibold">Tautan ini sudah tidak berlaku</h1>
        <p class="my-4">{{ $problem }}</p>
        <a class="underline" href="{{ route('login') }}">Masuk</a> · <a class="underline" href="/">Kembali ke halaman utama</a>
    @else
        <h1 class="text-xl font-semibold">Selamat datang, {{ $undangan->nama }}</h1>
        <p class="my-4">{{ $undangan->usaha->nama_usaha }} mengundang Anda sebagai Pekerja.</p>
        <form method="post" class="space-y-4">
            @csrf
            @if ($error)
                <p role="alert" class="text-red-700">{{ $error }}</p>
            @endif
            <label class="block">Kata sandi (minimal 8 karakter)
                <input class="mt-1 w-full rounded" type="password" name="password" autocomplete="new-password" minlength="8" required>
            </label>
            <label class="block">Konfirmasi kata sandi
                <input class="mt-1 w-full rounded" type="password" name="password_confirmation" autocomplete="new-password" required>
            </label>
            <button class="w-full rounded bg-green-800 p-3 font-semibold text-white">Aktifkan akun</button>
        </form>
    @endif
</main>
</body>
</html>
