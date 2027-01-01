<x-publik-layout judul="Portal Berita Kampus" :statis="true">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900">Portal Berita Kampus</h1>
            <p class="mt-1 text-sm text-gray-600">Berita akademik, kegiatan, prestasi, dan pengumuman resmi kampus.</p>
        </div>
        <a href="{{ route('kasus.berita.kelola') }}" class="rounded-md bg-gray-800 px-3 py-2 text-sm font-medium text-white hover:bg-gray-700">
            Kelola Berita (Redaksi)
        </a>
    </div>

    <div class="mt-5 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('kasus.berita.daftar') }}"
           class="rounded-full px-3 py-1 {{ $kategoriAktif === null ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
            Semua
        </a>
        @foreach ($kategoriDaftar as $kat)
            <a href="{{ route('kasus.berita.daftar', ['kategori' => $kat]) }}"
               class="rounded-full px-3 py-1 {{ $kategoriAktif === $kat ? 'bg-gray-900 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }}">
                {{ $kat }}
            </a>
        @endforeach
    </div>

    <div class="mt-6 space-y-4">
        @forelse ($berita as $item)
            <article class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-100">
                @if ($item->foto_path !== null)
                    <img src="{{ route('kasus.berita.foto', $item) }}"
                         alt="{{ $item->judul }}"
                         class="h-52 w-full object-cover"
                         loading="lazy">
                @endif
                <div class="p-5">
                    <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                        <span class="rounded bg-gray-100 px-2 py-0.5 font-medium text-gray-700">{{ $item->kategori }}</span>
                        <span>{{ $item->penulis?->name ?? 'Redaksi' }}</span>
                        @if ($item->diterbitkan_pada !== null)
                            <span>&middot;</span>
                            <time datetime="{{ $item->diterbitkan_pada->toIso8601String() }}">
                                {{ $item->diterbitkan_pada->format('d M Y H:i') }}
                            </time>
                        @endif
                    </div>
                    <h2 class="mt-2 text-lg font-semibold text-gray-900">
                        <a href="{{ route('kasus.berita.detail', $item) }}" class="hover:underline">
                            {{ $item->judul }}
                        </a>
                    </h2>
                    <p class="mt-2 text-sm text-gray-700">{{ $item->ringkasan }}</p>
                    <div class="mt-3">
                        <a href="{{ route('kasus.berita.detail', $item) }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                            Baca selengkapnya &rarr;
                        </a>
                    </div>
                </div>
            </article>
        @empty
            <div class="rounded-lg bg-white p-6 text-center text-sm text-gray-500 shadow-sm">
                Belum ada berita terbit untuk kategori ini.
            </div>
        @endforelse
    </div>
</x-publik-layout>
