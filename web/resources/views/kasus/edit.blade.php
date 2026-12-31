<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Ubah Berita
            </h2>
            <a href="{{ route('kasus.berita.kelola') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
                &larr; Kembali ke Kelola Berita
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <form method="POST" action="{{ route('kasus.berita.perbarui', $berita) }}" enctype="multipart/form-data" class="space-y-4">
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
                            <select id="kategori" name="kategori" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                @foreach ($kategoriDaftar as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori', $berita->kategori) === $kat)>{{ $kat }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('kategori')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="status" value="Status Terbit" />
                            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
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
                        <textarea id="isi" name="isi" rows="6" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>{{ old('isi', $berita->isi) }}</textarea>
                        <x-input-error :messages="$errors->get('isi')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="foto" value="Ganti Foto Berita (opsional, JPG/PNG maks. 2 MB)" />
                        @if ($berita->foto_nama !== null)
                            <p class="mt-1 text-xs text-gray-500">Foto saat ini: {{ $berita->foto_nama }}</p>
                        @endif
                        <input id="foto" name="foto" type="file" accept="image/jpeg,image/png" class="mt-1 block w-full text-sm text-gray-600" />
                        <x-input-error :messages="$errors->get('foto')" class="mt-1" />
                    </div>

                    <div class="flex items-center gap-3">
                        <x-primary-button>Simpan Perubahan</x-primary-button>
                        <a href="{{ route('kasus.berita.kelola') }}" class="text-sm text-gray-600 hover:underline">Batal</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
