<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-bold text-xl text-slate-900 leading-tight">Redaksi Portal Berita</h2>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 border border-indigo-200">
                        Wajib Login
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-500">Tulis artikel baru, unggah foto ke S3, dan kelola status terbit berita kampus.</p>
            </div>
            <a href="{{ route('kasus.berita.daftar') }}"
               class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                Lihat Portal Publik &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 border border-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            {{-- Ringkasan Statistik Redaksi --}}
            <div class="grid gap-4 grid-cols-2 sm:grid-cols-4">
                <div class="rounded-2xl bg-white p-4 border border-slate-200 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Total Artikel Anda</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900">{{ $berita->count() }}</p>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-slate-200 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Terbit (Publik)</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-600">{{ $berita->where('status', 'terbit')->count() }}</p>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-slate-200 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Draf (Internal)</p>
                    <p class="mt-1 text-2xl font-bold text-amber-600">{{ $berita->where('status', 'draf')->count() }}</p>
                </div>
                <div class="rounded-2xl bg-white p-4 border border-slate-200 shadow-sm">
                    <p class="text-xs font-medium text-slate-500">Foto di S3</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-600">{{ $berita->whereNotNull('foto_path')->count() }}</p>
                </div>
            </div>

            <div class="grid gap-6 lg:grid-cols-12 items-start">
                {{-- Formulir Tulis Berita --}}
                <div class="lg:col-span-5 rounded-2xl bg-white p-6 shadow-sm border border-slate-200">
                    <h3 class="text-base font-bold text-slate-900">Tulis Berita Baru</h3>
                    <p class="mt-1 text-xs text-slate-500">Foto opsional (JPG/PNG maks. 2 MB) divalidasi dari isi berkas dan disimpan ke S3.</p>

                    <form method="POST" action="{{ route('kasus.berita.simpan') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                        @csrf

                        <div>
                            <x-input-label for="judul" value="Judul Berita" />
                            <x-text-input id="judul" name="judul" type="text" class="mt-1 block w-full" :value="old('judul')" maxlength="160" placeholder="Contoh: Jadwal Wisuda Periode Genap" required />
                            <x-input-error :messages="$errors->get('judul')" class="mt-1" />
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <x-input-label for="kategori" value="Kategori" />
                                <select id="kategori" name="kategori" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" required>
                                    @foreach ($kategoriDaftar as $kat)
                                        <option value="{{ $kat }}" @selected(old('kategori', 'Kampus') === $kat)>{{ $kat }}</option>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('kategori')" class="mt-1" />
                            </div>

                            <div>
                                <x-input-label for="status" value="Status Terbit" />
                                <select id="status" name="status" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" required>
                                    <option value="terbit" @selected(old('status', 'terbit') === 'terbit')>Terbit (Publik)</option>
                                    <option value="draf" @selected(old('status') === 'draf')>Draf (Privat)</option>
                                </select>
                                <x-input-error :messages="$errors->get('status')" class="mt-1" />
                            </div>
                        </div>

                        <div>
                            <x-input-label for="ringkasan" value="Ringkasan Singkat" />
                            <x-text-input id="ringkasan" name="ringkasan" type="text" class="mt-1 block w-full" :value="old('ringkasan')" maxlength="300" placeholder="1–2 kalimat inti berita" required />
                            <x-input-error :messages="$errors->get('ringkasan')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="isi" value="Isi Berita Lengkap" />
                            <textarea id="isi" name="isi" rows="5" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" placeholder="Tulis paragraf lengkap berita di sini..." required>{{ old('isi') }}</textarea>
                            <x-input-error :messages="$errors->get('isi')" class="mt-1" />
                        </div>

                        <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-3.5">
                            <x-input-label for="foto" value="Foto Berita (opsional, JPG/PNG maks. 2 MB)" />
                            <input id="foto" name="foto" type="file" accept="image/jpeg,image/png" class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                            <x-input-error :messages="$errors->get('foto')" class="mt-1" />
                        </div>

                        <div class="pt-1">
                            <x-primary-button class="w-full justify-center py-2.5 bg-indigo-600 hover:bg-indigo-700">
                                Simpan Berita
                            </x-primary-button>
                        </div>
                    </form>
                </div>

                {{-- Daftar Artikel Milik Penulis --}}
                <div class="lg:col-span-7 rounded-2xl bg-white p-6 shadow-sm border border-slate-200">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="text-base font-bold text-slate-900">Daftar Berita Anda</h3>
                        <span class="text-xs text-slate-500">{{ $berita->count() }} artikel</span>
                    </div>

                    <div class="mt-4 divide-y divide-slate-100">
                        @forelse ($berita as $item)
                            <div class="py-4 first:pt-1 last:pb-1 flex flex-wrap items-start justify-between gap-4">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-700">{{ $item->kategori }}</span>
                                        <span class="rounded-full px-2.5 py-0.5 font-medium {{ $item->status === 'terbit' ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' }}">
                                            {{ $item->status === 'terbit' ? 'Terbit' : 'Draf' }}
                                        </span>
                                        @if ($item->foto_path !== null)
                                            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-indigo-700">Foto: {{ $item->foto_nama }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-2 font-semibold text-slate-900">{{ $item->judul }}</p>
                                    <p class="mt-1 text-sm text-slate-600 line-clamp-2">{{ $item->ringkasan }}</p>
                                </div>
                                <div class="flex items-center gap-2 text-xs font-medium shrink-0">
                                    @if ($item->status === 'terbit')
                                        <a href="{{ route('kasus.berita.detail', $item) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-indigo-600 hover:bg-indigo-50 transition">Lihat</a>
                                    @endif
                                    <a href="{{ route('kasus.berita.edit', $item) }}" class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-slate-700 hover:bg-slate-100 transition">Ubah</a>
                                    <form method="POST" action="{{ route('kasus.berita.hapus', $item) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg border border-red-200 px-2.5 py-1.5 text-red-600 hover:bg-red-50 transition">Hapus</button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="py-10 text-center text-sm text-slate-500">
                                Anda belum menulis berita. Gunakan formulir di samping untuk membuat berita pertama.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
