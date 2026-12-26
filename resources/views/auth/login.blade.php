<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">
    <title>Masuk - {{ config('app.name', 'SoBiHub') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="flex min-h-screen items-center justify-center p-4">
    <form method="POST" action="{{ url('/login') }}"
        class="w-full max-w-sm space-y-4 overflow-hidden rounded-3xl border border-slate-200 bg-white p-7 shadow-xl shadow-slate-900/5">
        @csrf
        <img src="{{ asset('images/logo-horizontal-light.png') }}" alt="Beasiswa Pertamina Universitas Malikussaleh"
            class="mx-auto mb-1 h-14 w-auto max-w-full">
        <p class="eyebrow"><span class="inline-block h-2 w-2 rounded-full bg-brand-600"></span> Beasiswa Sobat Bumi</p>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900">Sobi<span class="text-brand-600">Hub</span>
        </h1>
        <p class="text-sm text-slate-500">Masuk untuk mengelola dana & laporan beasiswa.</p>
        @if ($errors->any())
            <p class="rounded-lg bg-rose-50 p-2 text-sm text-rose-700">{{ $errors->first() }}</p>
        @endif
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required autofocus
            class="w-full border border-slate-300 px-3 py-2.5">
        <input type="password" name="password" placeholder="Kata sandi" required
            class="w-full border border-slate-300 px-3 py-2.5">
        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Ingat
            saya</label>
        <button class="w-full bg-brand-600 py-2.5 font-semibold text-white hover:bg-brand-700">Masuk</button>
    </form>
</body>

</html>
