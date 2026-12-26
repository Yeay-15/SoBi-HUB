<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('images/icon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <title>@yield('title', 'Dashboard') - {{ config('app.name', 'SoBiHub') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        [x-cloak] {
            display: none !important
        }
    </style>
</head>

<body class="min-h-screen antialiased">
    @php
        $icons = [
            'home' => 'M3 10.5 12 3l9 7.5M5 9.5V20a1 1 0 0 0 1 1h4v-6h4v6h4a1 1 0 0 0 1-1V9.5',
            'in' => 'M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2',
            'out' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3Zm3 5h6m-6 4h6',
            'cap' => 'm2 9 10-5 10 5-10 5L2 9Zm4 2.5V16c0 1.5 2.7 3 6 3s6-1.5 6-3v-4.5M22 9v6',
            'leaf' => 'M5 19c0-8 5-14 15-14 0 10-6 15-14 15m-1 0c0-4 3-7 8-9',
            'folder' => 'M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V7Z',
            'doc' => 'M7 3h7l5 5v11a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Zm7 0v5h5M9 13h6m-6 4h6',
            'cog' =>
                'M12 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6Zm7.4-2a7.5 7.5 0 0 0 0-2l2-1.5-2-3.4-2.3 1a7.6 7.6 0 0 0-1.7-1L15 3.5h-4l-.4 2.6a7.6 7.6 0 0 0-1.7 1l-2.3-1-2 3.4 2 1.5a7.5 7.5 0 0 0 0 2l-2 1.5 2 3.4 2.3-1c.5.4 1.1.7 1.7 1l.4 2.6h4l.4-2.6c.6-.3 1.2-.6 1.7-1l2.3 1 2-3.4-2-1.5Z',
            'out_door' => 'M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3M10 8l-4 4 4 4m-4-4h11',
        ];
        $groups = [
            'Ringkasan' => [['dashboard', 'Dashboard', 'dashboard', 'home']],
            'Keuangan' => [
                ['funding.index', 'Dana Masuk', 'funding*', 'in'],
                ['transactions.index', 'Pengeluaran', 'transactions*', 'out'],
            ],
            'Beasiswa' => [
                ['academic.index', 'Akademik', 'academic*', 'cap'],
                ['activities.index', 'Kegiatan', 'activities*', 'leaf'],
            ],
            'Dokumen' => [
                ['archive.index', 'Arsip', 'archive*', 'folder'],
                ['reports.index', 'Laporan', 'reports*', 'doc'],
            ],
            'Akun' => [['settings.edit', 'Pengaturan', 'settings*', 'cog']],
        ];
        $authName = auth()->user()?->name ?? 'Pengguna';
        $initials = \Illuminate\Support\Str::of($authName)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn($w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('');
    @endphp

    {{-- Sidebar (desktop tetap, mobile drawer) --}}
    <div x-data="{ menu: false }" x-on:keydown.escape.window="menu = false">
        <div x-show="menu" x-cloak class="fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm lg:hidden"
            @click="menu = false"></div>

        <aside
            class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
            :class="{ '!translate-x-0': menu }">
            <a href="{{ route('dashboard') }}" class="block shrink-0 border-b border-slate-100 px-5 py-4"
                aria-label="SobiHub - Beranda">
                <img src="{{ asset('images/logo-horizontal-light.png') }}"
                    alt="Beasiswa Pertamina Universitas Malikussaleh" class="h-11 w-auto max-w-full">
                <p class="mt-2 text-xs font-bold uppercase tracking-[.14em] text-slate-400">Sobi<span
                        class="text-brand-600">Hub</span> · Sobat Bumi</p>
            </a>

            <nav class="flex-1 overflow-y-auto px-4 pb-4">
                @foreach ($groups as $label => $items)
                    <p class="nav-label">{{ $label }}</p>
                    @foreach ($items as [$route, $text, $pattern, $icon])
                        <a href="{{ route($route) }}" class="nav-link"
                            @if (request()->routeIs($pattern)) aria-current="page" @endif @click="menu = false">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"
                                stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="{{ $icons[$icon] }}" />
                            </svg>
                            {{ $text }}
                        </a>
                    @endforeach
                @endforeach
            </nav>

            <div class="flex items-center gap-3 border-t border-slate-100 p-4">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-500 text-sm font-bold text-white">
                    {{ $initials }}</div>
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-slate-900">{{ $authName }}</p>
                    <p class="truncate text-xs text-slate-500">Beasiswa Sobat Bumi</p>
                </div>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="rounded-lg p-2 text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                        aria-label="Keluar" title="Keluar">
                        <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8"
                            stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="{{ $icons['out_door'] }}" />
                        </svg>
                    </button>
                </form>
            </div>
        </aside>

        <div class="lg:pl-72">
            <header
                class="sticky top-0 z-30 flex h-16 items-center gap-3 border-b border-slate-200 bg-white/85 px-4 backdrop-blur lg:px-8">
                <button class="rounded-lg p-2 text-slate-700 hover:bg-slate-100 lg:hidden" @click="menu = true"
                    aria-label="Buka menu">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2"
                        stroke-linecap="round" aria-hidden="true">
                        <path d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                </button>
                <p class="text-sm font-semibold text-slate-800">@yield('title', 'Dashboard')</p>
                <span
                    class="ml-auto hidden rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-600 sm:inline">Beasiswa
                    Sobat Bumi</span>
            </header>

            <main class="mx-auto max-w-5xl px-4 py-6 lg:px-8 lg:py-8">
                @if (session('status'))
                    <div
                        class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                        {{ session('status') }}</div>
                @endif
                @if (session('warning'))
                    <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                        <x-icon name="alert" class="inline h-4 w-4 align-[-3px]" /> {{ session('warning') }}
                        @if (session('warning_url'))
                            <a class="font-semibold underline" href="{{ session('warning_url') }}">Lihat transaksi
                                tersebut</a>
                        @endif
                    </div>
                @endif
                @if ($errors->any())
                    <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">Periksa kembali isian Anda:</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $e)
                                <li>{{ $e }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    {{-- Lightbox preview untuk file privat (gambar & PDF) --}}
    <div x-data="{ open: false, url: '', mime: '', name: '' }"
        x-on:open-preview.window="open = true; url = $event.detail.url; mime = $event.detail.mime; name = $event.detail.name"
        x-on:keydown.escape.window="open = false; url = ''" x-show="open" x-cloak
        class="fixed inset-0 z-50 flex flex-col bg-black/80 p-3 sm:p-6">
        <div class="mb-2 flex items-center justify-between text-white">
            <span class="truncate text-sm" x-text="name"></span>
            <button class="rounded-lg bg-white/10 px-3 py-1 text-sm hover:bg-white/20"
                @click="open = false; url = ''">Tutup</button>
        </div>
        <div class="flex-1 overflow-auto rounded-xl bg-white">
            <template x-if="open && mime.startsWith('image/')"><img :src="url" :alt="name"
                    class="mx-auto max-h-full max-w-full object-contain"></template>
            <template x-if="open && mime === 'application/pdf'"><iframe :src="url" class="h-full w-full"
                    title="Pratinjau PDF"></iframe></template>
        </div>
    </div>
</body>

</html>
