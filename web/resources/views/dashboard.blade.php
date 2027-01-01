<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">
                    Dasbor Redaksi &amp; Operasional
                </h2>
                <p class="mt-1 text-sm text-slate-500">{{ config('app.pemilik') }}</p>
            </div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-medium text-emerald-700 border border-emerald-200">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                Masuk sebagai {{ Auth::user()->name }}
            </span>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            {{-- Banner Ringkas --}}
            <div class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-900 p-6 text-white shadow-sm">
                <p class="text-xs font-medium uppercase tracking-wider text-indigo-200">Portal Berita Kampus &middot; Kasus 10</p>
                <h3 class="mt-1 text-xl font-bold">Halo, {{ Auth::user()->name }}!</h3>
                <p class="mt-1 text-sm text-slate-200">
                    Kelola publikasi berita kampus, pantau unggahan berkas object storage S3, atau buka halaman publik yang dapat di-cache.
                </p>
            </div>

            {{-- Fitur Utama Kasus 10 --}}
            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Modul Utama — Portal Berita Kampus</h4>
                <div class="grid gap-4 sm:grid-cols-2">
                    @includeIf('kasus.dasbor')
                </div>
            </div>

            {{-- Layanan Pendukung Cloud --}}
            <div>
                <h4 class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-3">Layanan Pendukung &amp; Kontrak Cloud</h4>
                <div class="grid gap-4 sm:grid-cols-2">
                    <a href="{{ route('berkas.index') }}" class="group block rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:border-indigo-400 hover:shadow transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold text-sm">S3</span>
                            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 border border-indigo-200">Wajib Login</span>
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-indigo-700">Manajemen Berkas (Object Storage)</h3>
                        <p class="mt-1 text-sm text-slate-600">Unggah gambar/PDF privat ke S3 dengan tautan unduh bertanda tangan (kedaluwarsa 5 menit).</p>
                        <span class="mt-4 inline-block text-sm font-medium text-indigo-600">Kelola Berkas &rarr;</span>
                    </a>

                    <a href="{{ route('tamu.index') }}" class="group block rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:border-emerald-400 hover:shadow transition">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-slate-100 text-slate-700 font-bold text-sm">BT</span>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">Akses Publik</span>
                        </div>
                        <h3 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-emerald-700">Buku Tamu &amp; Antrean Worker</h3>
                        <p class="mt-1 text-sm text-slate-600">Halaman buku tamu publik dan penguji job antrean asinkron (<code class="font-mono text-xs">KirimNotifikasi</code>).</p>
                        <span class="mt-4 inline-block text-sm font-medium text-emerald-700">Buka Buku Tamu &rarr;</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
