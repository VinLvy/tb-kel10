{{--
    GET /tamu (grup 'publik'): daftar baca-saja tanpa formulir, tanpa sesi,
    tanpa @csrf, sehingga sama untuk semua pengunjung dan boleh di-cache Nginx.
--}}
<x-publik-layout judul="Daftar Tamu Publik" :statis="true">
    <div class="max-w-3xl mx-auto">
        <div class="rounded-2xl bg-white p-6 shadow-sm border border-slate-200">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">
                        Cacheable 60s &middot; 0 Cookie
                    </span>
                    <h1 class="mt-2 text-2xl font-bold text-slate-900">Daftar Tamu {{ config('app.pemilik') }}</h1>
                    <p class="mt-1 text-xs text-slate-500">
                        Dibuat pukul <code class="font-mono text-slate-700">{{ now()->format('H:i:s') }}</code> oleh server <code class="font-mono text-slate-700">{{ gethostname() }}</code>
                    </p>
                </div>
                <a href="{{ route('tamu.index') }}"
                   class="inline-flex items-center rounded-xl bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 transition">
                    Tulis di Buku Tamu
                </a>
            </div>

            <ul class="mt-6 divide-y divide-slate-100">
                @forelse ($tamu as $t)
                    <li class="py-3 flex items-center justify-between gap-3 text-sm">
                        <span class="font-medium text-slate-800">{{ $t->nama }}</span>
                        <span class="text-xs text-slate-500 shrink-0">{{ $t->created_at->format('d-m H:i') }}</span>
                    </li>
                @empty
                    <li class="py-6 text-center text-sm text-slate-500">Belum ada tamu.</li>
                @endforelse
            </ul>
        </div>
    </div>
</x-publik-layout>
