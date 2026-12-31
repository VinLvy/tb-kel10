<x-publik-layout :judul="$berita->judul" :statis="true">
    <div class="mb-4">
        <a href="{{ route('kasus.berita.daftar') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
            &larr; Kembali ke daftar berita
        </a>
    </div>

    <article class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-100">
        @if ($berita->foto_path !== null)
            <img src="{{ route('kasus.berita.foto', $berita) }}"
                 alt="{{ $berita->judul }}"
                 class="max-h-96 w-full object-cover">
        @endif

        <div class="p-6">
            <div class="flex flex-wrap items-center gap-2 text-xs text-gray-500">
                <span class="rounded bg-gray-100 px-2 py-0.5 font-medium text-gray-700">{{ $berita->kategori }}</span>
                <span>Ditulis oleh {{ $berita->penulis?->name ?? 'Redaksi' }}</span>
                @if ($berita->diterbitkan_pada !== null)
                    <span>&middot;</span>
                    <time datetime="{{ $berita->diterbitkan_pada->toIso8601String() }}">
                        {{ $berita->diterbitkan_pada->format('d M Y H:i') }}
                    </time>
                @endif
            </div>

            <h1 class="mt-3 text-2xl font-bold text-gray-900">{{ $berita->judul }}</h1>
            <p class="mt-2 text-base font-medium text-gray-600">{{ $berita->ringkasan }}</p>

            <div class="mt-6 whitespace-pre-line text-sm leading-relaxed text-gray-800">{{ $berita->isi }}</div>
        </div>
    </article>
</x-publik-layout>
