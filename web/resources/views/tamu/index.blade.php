{{-- Halaman utama (GET /): akses cepat Portal Berita Kampus + Buku Tamu starter. --}}
<x-publik-layout judul="Beranda">
    {{-- Banner Utama Portal Berita Kampus --}}
    <section class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-900 p-6 sm:p-8 text-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-6">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 border border-white/15">
                    {{ config('app.pemilik') }}
                </span>
                <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight">Portal Berita Kampus &amp; Buku Tamu</h1>
                <p class="mt-2 text-sm sm:text-base text-slate-200">
                    Baca berita kampus terbaru secara publik tanpa login, atau masuk ke Area Redaksi untuk menerbitkan artikel dan mengunggah foto ke object storage S3.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('kasus.berita.daftar') }}"
                   class="inline-flex items-center rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-slate-900 shadow-sm hover:bg-indigo-50 transition">
                    Buka Portal Berita &rarr;
                </a>
                <a href="{{ route('kasus.berita.kelola') }}"
                   class="inline-flex items-center rounded-xl bg-indigo-500/30 px-4 py-2.5 text-sm font-medium text-white border border-white/20 hover:bg-indigo-500/50 transition">
                    Area Redaksi (Login)
                </a>
            </div>
        </div>
    </section>

    {{-- Bagian Buku Tamu (menjaga kontrak starter & uji fungsional F-03..F-07) --}}
    <section class="mt-8 grid gap-6 lg:grid-cols-12 items-start">
        <div class="lg:col-span-5 rounded-2xl bg-white p-6 shadow-sm border border-slate-200">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">Buku Tamu Pengunjung</h2>
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">
                    Tanpa Login
                </span>
            </div>
            <p class="mt-1 text-xs text-slate-500">
                Catat kunjungan Anda. Pengiriman diproses dengan validasi CSRF dan memicu job notifikasi asinkron.
            </p>

            @if (session('status'))
                <div class="mt-4 rounded-xl bg-emerald-50 p-3 text-sm font-medium text-emerald-800 border border-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('tamu.simpan') }}" class="mt-4 space-y-3">
                @csrf
                <div>
                    <x-input-label for="nama" value="Nama Pengunjung" />
                    <x-text-input id="nama" name="nama" :value="old('nama')" required maxlength="80"
                        placeholder="Masukkan nama Anda" class="mt-1 w-full" />
                    <x-input-error :messages="$errors->get('nama')" class="mt-1" />
                </div>
                <x-primary-button class="w-full justify-center py-2.5 bg-indigo-600 hover:bg-indigo-700">
                    Simpan
                </x-primary-button>
            </form>

            <div class="mt-5 pt-4 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>Server: <code class="font-mono text-slate-700">{{ gethostname() }}</code></span>
                <a href="{{ route('tamu.publik') }}" class="font-medium text-indigo-600 hover:underline">Versi Cache Publik &rarr;</a>
            </div>
        </div>

        <div class="lg:col-span-7 rounded-2xl bg-white p-6 shadow-sm border border-slate-200">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-slate-900">20 Pengunjung Terbaru</h2>
                <span class="text-xs text-slate-500">{{ $tamu->count() }} entri</span>
            </div>

            <ul class="mt-4 divide-y divide-slate-100">
                @forelse ($tamu as $t)
                    <li class="py-3 flex items-center justify-between gap-3 text-sm">
                        <span class="font-medium text-slate-800">{{ $t->nama }}</span>
                        <span class="text-xs text-slate-500 shrink-0">{{ $t->created_at->format('d-m H:i') }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-500">Belum ada tamu tercatat.</li>
                @endforelse
            </ul>
        </div>
    </section>
</x-publik-layout>
