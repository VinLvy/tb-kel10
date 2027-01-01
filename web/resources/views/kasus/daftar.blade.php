<x-publik-layout judul="Portal Berita Kampus" :statis="true">
    {{-- Hero Banner --}}
    <section class="rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-indigo-900 p-6 sm:p-8 text-white shadow-sm">
        <div class="flex flex-wrap items-end justify-between gap-6">
            <div class="max-w-2xl">
                <div class="inline-flex items-center gap-2 rounded-full bg-white/10 px-3 py-1 text-xs font-medium text-indigo-100 border border-white/15">
                    <span class="h-1.5 w-1.5 rounded-full bg-emerald-400"></span>
                    Halaman Publik &middot; Bebas dibaca tanpa login
                </div>
                <h1 class="mt-3 text-2xl sm:text-3xl font-bold tracking-tight">Portal Berita Kampus</h1>
                <p class="mt-2 text-sm sm:text-base text-slate-200">
                    Liputan resmi akademik, kegiatan mahasiswa, prestasi, dan pengumuman terbaru kampus.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('kasus.berita.kelola') }}"
                   class="inline-flex items-center rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 shadow-sm hover:bg-indigo-50 transition">
                    Tulis Berita (Login Redaksi)
                </a>
                <a href="{{ route('kasus.api.berita.daftar') }}"
                   class="inline-flex items-center rounded-xl bg-white/10 px-3.5 py-2.5 text-sm font-medium text-white border border-white/20 hover:bg-white/20 transition">
                    JSON API
                </a>
            </div>
        </div>
    </section>

    {{-- Filter Kategori --}}
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('kasus.berita.daftar') }}"
               class="rounded-full px-3.5 py-1.5 font-medium transition {{ $kategoriAktif === null ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100' }}">
                Semua
            </a>
            @foreach ($kategoriDaftar as $kat)
                <a href="{{ route('kasus.berita.daftar', ['kategori' => $kat]) }}"
                   class="rounded-full px-3.5 py-1.5 font-medium transition {{ $kategoriAktif === $kat ? 'bg-indigo-600 text-white shadow-sm' : 'bg-white text-slate-700 border border-slate-200 hover:bg-slate-100' }}">
                    {{ $kat }}
                </a>
            @endforeach
        </div>
        <p class="text-xs text-slate-500">
            Menampilkan {{ $berita->count() }} berita terbaru
        </p>
    </div>

    {{-- Grid Kartu Berita --}}
    <div class="mt-6 grid gap-6 md:grid-cols-2">
        @forelse ($berita as $item)
            <article class="group flex flex-col overflow-hidden rounded-2xl bg-white shadow-sm border border-slate-200 hover:border-indigo-300 hover:shadow-md transition">
                @if ($item->foto_path !== null)
                    <a href="{{ route('kasus.berita.detail', $item) }}" class="block overflow-hidden bg-slate-100">
                        <img src="{{ route('kasus.berita.foto', $item) }}"
                             alt="{{ $item->judul }}"
                             class="h-52 w-full object-cover group-hover:scale-[1.02] transition duration-300"
                             loading="lazy">
                    </a>
                @else
                    <a href="{{ route('kasus.berita.detail', $item) }}"
                       class="flex h-36 w-full items-end bg-gradient-to-br from-slate-800 to-indigo-800 p-5 text-white">
                        <span class="rounded-md bg-white/15 px-2.5 py-1 text-xs font-medium backdrop-blur-sm">
                            {{ $item->kategori }}
                        </span>
                    </a>
                @endif

                <div class="flex flex-1 flex-col p-5">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500">
                        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 font-medium text-indigo-700">
                            {{ $item->kategori }}
                        </span>
                        <span>{{ $item->penulis?->name ?? 'Redaksi' }}</span>
                        @if ($item->diterbitkan_pada !== null)
                            <span>&middot;</span>
                            <time datetime="{{ $item->diterbitkan_pada->toIso8601String() }}">
                                {{ $item->diterbitkan_pada->format('d M Y, H:i') }}
                            </time>
                        @endif
                    </div>

                    <h2 class="mt-3 text-lg font-bold text-slate-900 leading-snug group-hover:text-indigo-700 transition">
                        <a href="{{ route('kasus.berita.detail', $item) }}">
                            {{ $item->judul }}
                        </a>
                    </h2>

                    <p class="mt-2 flex-1 text-sm text-slate-600 leading-relaxed">
                        {{ $item->ringkasan }}
                    </p>

                    <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-sm">
                        <a href="{{ route('kasus.berita.detail', $item) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">
                            Baca selengkapnya &rarr;
                        </a>
                        @if ($item->foto_path !== null)
                            <span class="text-xs text-slate-400">Foto S3</span>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <div class="md:col-span-2 rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center">
                <p class="text-base font-semibold text-slate-800">Belum ada berita terbit untuk kategori ini.</p>
                <p class="mt-1 text-sm text-slate-500">Masuk ke Area Redaksi untuk menerbitkan artikel berita pertama.</p>
                <a href="{{ route('kasus.berita.kelola') }}"
                   class="mt-4 inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 transition">
                    Masuk ke Redaksi &rarr;
                </a>
            </div>
        @endforelse
    </div>
</x-publik-layout>
