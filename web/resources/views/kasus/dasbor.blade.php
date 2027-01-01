<a href="{{ route('kasus.berita.kelola') }}" class="group block rounded-2xl border border-indigo-200 bg-white p-6 shadow-sm hover:border-indigo-400 hover:shadow transition">
    <div class="flex items-center justify-between gap-2">
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 font-bold text-sm">RB</span>
        <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 border border-indigo-200">Wajib Login</span>
    </div>
    <h3 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-indigo-700">Redaksi Portal Berita</h3>
    <p class="mt-1 text-sm text-slate-600">Tulis, ubah, terbitkan, dan unggah foto artikel berita kampus ke object storage S3.</p>
    <span class="mt-4 inline-block text-sm font-medium text-indigo-600">Buka Redaksi &rarr;</span>
</a>

<a href="{{ route('kasus.berita.daftar') }}" class="group block rounded-2xl border border-slate-200 bg-white p-6 shadow-sm hover:border-emerald-400 hover:shadow transition">
    <div class="flex items-center justify-between gap-2">
        <span class="inline-flex h-10 w-10 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600 font-bold text-sm">PB</span>
        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">Akses Publik</span>
    </div>
    <h3 class="mt-4 text-base font-semibold text-slate-900 group-hover:text-emerald-700">Portal Berita Publik</h3>
    <p class="mt-1 text-sm text-slate-600">Halaman baca berita tanpa sesi/cookie dengan header Cache-Control 60 detik untuk trafik ramai.</p>
    <span class="mt-4 inline-block text-sm font-medium text-emerald-700">Lihat Halaman Publik &rarr;</span>
</a>
