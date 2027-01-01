{{--
    Tata letak terpadu untuk halaman publik & halaman utama.
    :statis="true" untuk grup 'publik' (/berita, /berita/{slug}, /tamu):
    TIDAK boleh memanggil auth(), session(), atau @csrf di server agar tetap
    0 Set-Cookie & Cache-Control: max-age=60, public. Penyelarasan status
    login di browser dilakukan ringan oleh resources/js/app.js via /berita/status-sesi.
--}}
@props(['judul' => null, 'statis' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $judul ? $judul.' · ' : '' }}{{ config('app.pemilik') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 min-h-screen flex flex-col">
        @if (! $statis && auth()->check())
            {{-- Sudah login pada halaman non-statis (/): pakai navbar terautentikasi yang 100% identik --}}
            @include('layouts.navigation')
        @else
            <header @if ($statis) data-nav-statis="1" @endif class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
                <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 items-center justify-between gap-4">
                        {{-- Brand + Navigasi Utama Seragam --}}
                        <div class="flex items-center gap-6 min-w-0">
                            <a href="{{ route('kasus.berita.daftar') }}" class="shrink-0 leading-tight group">
                                <span class="block text-base font-bold tracking-tight text-slate-900 group-hover:text-indigo-700 transition">Portal Berita Kampus</span>
                                <span class="block text-[11px] text-slate-500 truncate max-w-[220px]">{{ config('app.pemilik') }}</span>
                            </a>

                            <nav class="hidden md:flex items-center gap-1 text-sm">
                                <a href="{{ route('kasus.berita.daftar') }}"
                                   class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('kasus.berita.daftar', 'kasus.berita.detail') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Portal Berita
                                </a>
                                <a href="{{ route('tamu.index') }}"
                                   class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('tamu.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                                    Buku Tamu
                                </a>
                                <span class="mx-1 h-4 w-px bg-slate-200" aria-hidden="true"></span>
                                <a href="{{ route('kasus.berita.kelola') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg font-medium transition text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                   title="Area Redaksi (perlu login)">
                                    <svg data-nav-guest class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Redaksi</span>
                                </a>
                                <a href="{{ route('berkas.index') }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-lg font-medium transition text-slate-600 hover:bg-slate-100 hover:text-slate-900"
                                   title="Manajemen Berkas S3 (perlu login)">
                                    <svg data-nav-guest class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                        <path fill-rule="evenodd" d="M10 1a4.5 4.5 0 00-4.5 4.5V9H5a2 2 0 00-2 2v6a2 2 0 002 2h10a2 2 0 002-2v-6a2 2 0 00-2-2h-.5V5.5A4.5 4.5 0 0010 1zm3 8V5.5a3 3 0 10-6 0V9h6z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Berkas</span>
                                </a>
                                <a data-nav-auth href="{{ route('dashboard') }}"
                                   class="hidden px-3 py-2 rounded-lg font-medium transition text-slate-600 hover:bg-slate-100 hover:text-slate-900">
                                    Dashboard
                                </a>
                            </nav>
                        </div>

                        {{-- Status Akses & Tombol Akun --}}
                        <div class="flex items-center gap-2 sm:gap-3 text-sm shrink-0">
                            {{-- Tampilan Belum Login --}}
                            <div data-nav-guest>
                                <div class="flex items-center gap-2 sm:gap-3">
                                    <span class="hidden sm:inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-medium text-emerald-700 border border-emerald-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                        Akses Publik
                                    </span>
                                    <a href="{{ route('register') }}"
                                       class="hidden sm:inline-flex px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:bg-slate-100 hover:text-slate-900 transition">
                                        Daftar
                                    </a>
                                    <a href="{{ route('login') }}"
                                       class="inline-flex items-center rounded-lg bg-indigo-600 px-3.5 py-1.5 font-medium text-white shadow-sm hover:bg-indigo-700 transition">
                                        Masuk Redaksi
                                    </a>
                                </div>
                            </div>

                            {{-- Tampilan Sudah Login (diaktifkan JS pada halaman statis saat sesi aktif) --}}
                            <div data-nav-auth class="hidden">
                                <div class="flex items-center gap-2 sm:gap-3">
                                    <span class="hidden sm:inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 border border-indigo-200">
                                        <span class="h-1.5 w-1.5 rounded-full bg-indigo-600"></span>
                                        Area Redaksi
                                    </span>
                                    <a href="{{ route('dashboard') }}"
                                       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 font-medium text-slate-700 hover:bg-slate-50 transition">
                                        <span data-nav-user class="max-w-[140px] truncate">Dashboard</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Navigasi Ringkas Ponsel --}}
                    <nav class="flex md:hidden items-center gap-1 overflow-x-auto pb-2.5 text-xs">
                        <a href="{{ route('kasus.berita.daftar') }}"
                           class="shrink-0 px-2.5 py-1.5 rounded-md font-medium {{ request()->routeIs('kasus.berita.daftar', 'kasus.berita.detail') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                            Portal Berita
                        </a>
                        <a href="{{ route('tamu.index') }}"
                           class="shrink-0 px-2.5 py-1.5 rounded-md font-medium {{ request()->routeIs('tamu.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">
                            Buku Tamu
                        </a>
                        <a href="{{ route('kasus.berita.kelola') }}"
                           class="shrink-0 px-2.5 py-1.5 rounded-md font-medium text-slate-600 hover:bg-slate-100">
                            Redaksi<span data-nav-guest> (Login)</span>
                        </a>
                        <a href="{{ route('berkas.index') }}"
                           class="shrink-0 px-2.5 py-1.5 rounded-md font-medium text-slate-600 hover:bg-slate-100">
                            Berkas<span data-nav-guest> (Login)</span>
                        </a>
                        <a data-nav-auth href="{{ route('dashboard') }}"
                           class="hidden shrink-0 px-2.5 py-1.5 rounded-md font-medium text-slate-600 hover:bg-slate-100">
                            Dashboard
                        </a>
                    </nav>
                </div>
            </header>
        @endif

        <main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
            {{ $slot }}
        </main>

        <footer class="border-t border-slate-200 bg-white mt-auto">
            <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-500">
                <p>{{ config('app.pemilik') }} &middot; Kasus 10 Komputasi Awan</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('kasus.berita.daftar') }}" class="hover:text-slate-800">Portal Berita</a>
                    <a href="{{ route('tamu.publik') }}" class="hover:text-slate-800">Daftar Tamu Publik</a>
                    <a href="{{ route('kasus.api.berita.daftar') }}" class="hover:text-slate-800">API Berita</a>
                    <a href="/health" class="hover:text-slate-800">Status Sistem</a>
                </div>
            </div>
        </footer>
    </body>
</html>
