<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-xl text-slate-900 leading-tight">Ubah Berita</h2>
                <p class="mt-1 text-sm text-slate-500">Perbarui konten, status terbit, atau ganti foto berita di object storage S3.</p>
            </div>
            <a href="{{ route('kasus.berita.kelola') }}"
               class="inline-flex items-center rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 transition">
                &larr; Kembali ke Redaksi
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-2xl bg-white p-6 sm:p-8 shadow-sm border border-slate-200">
                <form method="POST" action="{{ route('kasus.berita.perbarui', $berita) }}" enctype="multipart/form-data" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="judul" value="Judul Berita" />
                        <x-text-input id="judul" name="judul" type="text" class="mt-1 block w-full" :value="old('judul', $berita->judul)" maxlength="160" required />
                        <x-input-error :messages="$errors->get('judul')" class="mt-1" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="kategori" value="Kategori" />
                            <select id="kategori" name="kategori" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" required>
                                @foreach ($kategoriDaftar as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori', $berita->kategori) === $kat)>{{ $kat }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('kategori')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="status" value="Status Terbit" />
                            <select id="status" name="status" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" required>
                                <option value="terbit" @selected(old('status', $berita->status) === 'terbit')>Terbit (tampil publik)</option>
                                <option value="draf" @selected(old('status', $berita->status) === 'draf')>Draf (belum tampil publik)</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="ringkasan" value="Ringkasan Singkat" />
                        <x-text-input id="ringkasan" name="ringkasan" type="text" class="mt-1 block w-full" :value="old('ringkasan', $berita->ringkasan)" maxlength="300" required />
                        <x-input-error :messages="$errors->get('ringkasan')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="isi" value="Isi Berita" />
                        <textarea id="isi" name="isi" rows="6" class="mt-1 block w-full rounded-md border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm" required>{{ old('isi', $berita->isi) }}</textarea>
                        <x-input-error :messages="$errors->get('isi')" class="mt-1" />
                    </div>

                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-4">
                        <x-input-label for="foto" value="Ganti Foto Berita (opsional, JPG/PNG maks. 2 MB)" />
                        @if ($berita->foto_nama !== null)
                            <p class="mt-1 text-xs text-slate-500">Foto saat ini: <strong>{{ $berita->foto_nama }}</strong></p>
                        @endif
                        <input id="foto" name="foto" type="file" accept="image/jpeg,image/png" class="mt-2 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100" />
                        <x-input-error :messages="$errors->get('foto')" class="mt-1" />
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <x-primary-button class="bg-indigo-600 hover:bg-indigo-700">Simpan Perubahan</x-primary-button>
                        <a href="{{ route('kasus.berita.kelola') }}" class="text-sm font-medium text-slate-600 hover:text-slate-900">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
