<header x-data="{ open: false }" class="sticky top-0 z-30 bg-white/95 backdrop-blur border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 items-center justify-between gap-4">
            {{-- Brand + Navigasi Utama Seragam --}}
            <div class="flex items-center gap-6 min-w-0">
                <a href="{{ route('kasus.berita.daftar') }}" class="flex items-center gap-2.5 shrink-0 group">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg bg-indigo-600 text-white font-bold text-sm shadow-sm group-hover:bg-indigo-700 transition">
                        PB
                    </span>
                    <div class="leading-tight">
                        <span class="block text-sm font-bold text-slate-900">Portal Berita Kampus</span>
                        <span class="block text-[11px] text-slate-500 truncate max-w-[180px]">{{ config('app.pemilik') }}</span>
                    </div>
                </a>

                {{-- Urutan link identik dengan halaman publik --}}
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
                    @includeIf('kasus.menu', ['gaya' => 'desktop'])
                    <a href="{{ route('berkas.index') }}"
                       class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('berkas.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Berkas
                    </a>
                    <a href="{{ route('dashboard') }}"
                       class="px-3 py-2 rounded-lg font-medium transition {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">
                        Dasbor
                    </a>
                </nav>
            </div>

            {{-- Status Redaksi & Menu Pengguna --}}
            <div class="hidden md:flex items-center gap-3 shrink-0">
                <span class="inline-flex items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 border border-indigo-200">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-600"></span>
                    Area Redaksi
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50 focus:outline-none transition">
                            <span class="max-w-[140px] truncate">{{ Auth::user()->name }}</span>
                            <svg class="h-4 w-4 text-slate-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil Akun
                        </x-dropdown-link>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                Keluar
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            {{-- Tombol Hamburger Ponsel --}}
            <div class="flex items-center md:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-lg text-slate-500 hover:text-slate-700 hover:bg-slate-100 focus:outline-none transition">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    {{-- Menu Responsif Ponsel --}}
    <div :class="{'block': open, 'hidden': ! open}" class="hidden md:hidden border-t border-slate-200 bg-white">
        <div class="px-4 pt-3 pb-2 space-y-1 text-sm">
            <a href="{{ route('kasus.berita.daftar') }}"
               class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('kasus.berita.daftar', 'kasus.berita.detail') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                Portal Berita (Publik)
            </a>
            <a href="{{ route('tamu.index') }}"
               class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('tamu.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                Buku Tamu (Publik)
            </a>
            @includeIf('kasus.menu', ['gaya' => 'ponsel'])
            <a href="{{ route('berkas.index') }}"
               class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('berkas.*') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                Berkas S3
            </a>
            <a href="{{ route('dashboard') }}"
               class="block px-3 py-2 rounded-lg font-medium {{ request()->routeIs('dashboard') ? 'bg-indigo-50 text-indigo-700' : 'text-slate-700 hover:bg-slate-50' }}">
                Dasbor
            </a>
        </div>

        <div class="px-4 py-3 border-t border-slate-200">
            <div class="text-sm font-medium text-slate-800">{{ Auth::user()->name }}</div>
            <div class="text-xs text-slate-500">{{ Auth::user()->email }}</div>
            <div class="mt-3 flex flex-col gap-1 text-sm">
                <a href="{{ route('profile.edit') }}" class="px-3 py-1.5 rounded-lg text-slate-700 hover:bg-slate-50">Profil Akun</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full text-left px-3 py-1.5 rounded-lg text-red-600 hover:bg-red-50">
                        Keluar
                    </button>
                </form>
            </div>
        </div>
    </div>
</header>
