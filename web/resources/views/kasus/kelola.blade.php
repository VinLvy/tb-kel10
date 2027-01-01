<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Kelola Portal Berita Kampus
            </h2>
            <a href="{{ route('kasus.berita.daftar') }}" class="text-sm text-indigo-600 hover:text-indigo-800">
                Lihat Halaman Publik &rarr;
            </a>
        </div>
    </x-slot>

    <div class="py-10">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800 border border-green-200">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-lg font-semibold text-gray-900">Tulis Berita Baru</h3>
                <p class="mt-1 text-sm text-gray-600">Foto opsional (JPG/PNG maks. 2 MB) disimpan ke object storage S3 dengan nama acak.</p>

                <form method="POST" action="{{ route('kasus.berita.simpan') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <x-input-label for="judul" value="Judul Berita" />
                        <x-text-input id="judul" name="judul" type="text" class="mt-1 block w-full" :value="old('judul')" maxlength="160" required />
                        <x-input-error :messages="$errors->get('judul')" class="mt-1" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <x-input-label for="kategori" value="Kategori" />
                            <select id="kategori" name="kategori" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                @foreach ($kategoriDaftar as $kat)
                                    <option value="{{ $kat }}" @selected(old('kategori', 'Kampus') === $kat)>{{ $kat }}</option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('kategori')" class="mt-1" />
                        </div>

                        <div>
                            <x-input-label for="status" value="Status Terbit" />
                            <select id="status" name="status" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>
                                <option value="terbit" @selected(old('status', 'terbit') === 'terbit')>Terbit (tampil publik)</option>
                                <option value="draf" @selected(old('status') === 'draf')>Draf (belum tampil publik)</option>
                            </select>
                            <x-input-error :messages="$errors->get('status')" class="mt-1" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="ringkasan" value="Ringkasan Singkat" />
                        <x-text-input id="ringkasan" name="ringkasan" type="text" class="mt-1 block w-full" :value="old('ringkasan')" maxlength="300" required />
                        <x-input-error :messages="$errors->get('ringkasan')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="isi" value="Isi Berita" />
                        <textarea id="isi" name="isi" rows="5" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" required>{{ old('isi') }}</textarea>
                        <x-input-error :messages="$errors->get('isi')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="foto" value="Foto Berita (opsional, JPG/PNG maks. 2 MB)" />
                        <input id="foto" name="foto" type="file" accept="image/jpeg,image/png" class="mt-1 block w-full text-sm text-gray-600" />
                        <x-input-error :messages="$errors->get('foto')" class="mt-1" />
                    </div>

                    <div>
                        <x-primary-button>Simpan Berita</x-primary-button>
                    </div>
                </form>
            </div>

            <div class="bg-white p-6 shadow-sm sm:rounded-lg">
                <h3 class="text-lg font-semibold text-gray-900">Daftar Berita Anda</h3>

                <div class="mt-4 divide-y divide-gray-200">
                    @forelse ($berita as $item)
                        <div class="flex flex-wrap items-center justify-between gap-4 py-3">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded bg-gray-100 px-2 py-0.5 font-medium text-gray-700">{{ $item->kategori }}</span>
                                    <span class="rounded px-2 py-0.5 font-medium {{ $item->status === 'terbit' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                        {{ $item->status === 'terbit' ? 'Terbit' : 'Draf' }}
                                    </span>
                                    @if ($item->foto_path !== null)
                                        <span class="text-gray-500">Foto: {{ $item->foto_nama }}</span>
                                    @endif
                                </div>
                                <p class="mt-1 font-medium text-gray-900">{{ $item->judul }}</p>
                                <p class="text-sm text-gray-600">{{ $item->ringkasan }}</p>
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                @if ($item->status === 'terbit')
                                    <a href="{{ route('kasus.berita.detail', $item) }}" class="text-indigo-600 hover:underline">Lihat</a>
                                @endif
                                <a href="{{ route('kasus.berita.edit', $item) }}" class="text-gray-700 hover:underline">Ubah</a>
                                <form method="POST" action="{{ route('kasus.berita.hapus', $item) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-red-600 hover:underline">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="py-4 text-sm text-gray-500">Anda belum menulis berita.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
