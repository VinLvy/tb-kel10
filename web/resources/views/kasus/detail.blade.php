<x-publik-layout :judul="$berita->judul" :statis="true">
    <div class="max-w-4xl mx-auto">
        {{-- Breadcrumb --}}
        <nav class="mb-5 flex flex-wrap items-center gap-2 text-sm text-slate-500">
            <a href="{{ route('kasus.berita.daftar') }}" class="font-medium text-indigo-600 hover:text-indigo-800">
                &larr; Portal Berita
            </a>
            <span>/</span>
            <a href="{{ route('kasus.berita.daftar', ['kategori' => $berita->kategori]) }}" class="hover:text-slate-800">
                {{ $berita->kategori }}
            </a>
        </nav>

        <article class="overflow-hidden rounded-2xl bg-white shadow-sm border border-slate-200">
            @if ($berita->foto_path !== null)
                <div class="bg-slate-100">
                    <img src="{{ route('kasus.berita.foto', $berita) }}"
                         alt="{{ $berita->judul }}"
                         class="max-h-[460px] w-full object-cover">
                </div>
            @endif

            <div class="p-6 sm:p-8">
                <div class="flex flex-wrap items-center gap-2.5 text-xs text-slate-500">
                    <span class="rounded-full bg-indigo-50 px-3 py-1 font-semibold text-indigo-700">
                        {{ $berita->kategori }}
                    </span>
                    <span>Oleh <strong class="text-slate-700">{{ $berita->penulis?->name ?? 'Redaksi' }}</strong></span>
                    @if ($berita->diterbitkan_pada !== null)
                        <span>&middot;</span>
                        <time datetime="{{ $berita->diterbitkan_pada->toIso8601String() }}">
                            {{ $berita->diterbitkan_pada->format('d M Y, H:i') }} WIB
                        </time>
                    @endif
                </div>

                <h1 class="mt-4 text-2xl sm:text-3xl font-bold tracking-tight text-slate-900 leading-tight">
                    {{ $berita->judul }}
                </h1>

                <p class="mt-3 text-base sm:text-lg text-slate-600 leading-relaxed border-l-4 border-indigo-500 pl-4">
                    {{ $berita->ringkasan }}
                </p>

                <div class="mt-6 pt-6 border-t border-slate-100 whitespace-pre-line text-base leading-7 text-slate-800">{{ $berita->isi }}</div>
            </div>
        </article>

        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <a href="{{ route('kasus.berita.daftar') }}"
               class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 transition">
                &larr; Kembali ke Daftar Berita
            </a>
            <a href="{{ route('kasus.api.berita.detail', $berita) }}"
               class="text-xs font-medium text-slate-500 hover:text-indigo-600">
                Lihat JSON artikel ini
            </a>
        </div>
    </div>
</x-publik-layout>
