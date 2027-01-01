<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="font-bold text-xl text-slate-900 leading-tight">Berkas Saya (Object Storage S3)</h2>
                    <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-medium text-indigo-700 border border-indigo-200">
                        Wajib Login
                    </span>
                </div>
                <p class="mt-1 text-sm text-slate-500">Simpan gambar atau PDF privat ke object storage dengan tautan unduh bertanda tangan ({{ $menit }} menit).</p>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="rounded-xl bg-emerald-50 p-4 text-sm font-medium text-emerald-800 border border-emerald-200">
                    {{ session('status') }}
                </div>
            @endif

            <form method="POST" action="{{ route('berkas.simpan') }}" enctype="multipart/form-data"
                  class="rounded-2xl bg-white shadow-sm border border-slate-200 p-6 space-y-4">
                @csrf
                <div>
                    <x-input-label for="berkas" value="Pilih berkas (JPG, PNG, atau PDF, maks. 2 MB)" />
                    <input id="berkas" name="berkas" type="file" required accept=".jpg,.jpeg,.png,.pdf"
                           class="mt-2 block w-full text-sm text-slate-600 file:mr-4 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-indigo-700 hover:file:bg-indigo-100">
                    <x-input-error :messages="$errors->get('berkas')" class="mt-2" />
                </div>
                <x-primary-button class="bg-indigo-600 hover:bg-indigo-700">Unggah</x-primary-button>
            </form>

            <div class="overflow-hidden rounded-2xl bg-white shadow-sm border border-slate-200">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                            <tr>
                                <th class="px-5 py-3">Nama Berkas</th>
                                <th class="px-5 py-3">Ukuran</th>
                                <th class="px-5 py-3">Diunggah</th>
                                <th class="px-5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($berkas as $b)
                                <tr class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3.5 font-medium text-slate-800 break-all">{{ $b->nama_tampil }}</td>
                                    <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ number_format($b->ukuran / 1024, 1, ',', '.') }} KB</td>
                                    <td class="px-5 py-3.5 text-slate-600 whitespace-nowrap">{{ $b->created_at->format('d-m-Y H:i') }}</td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-3">
                                            <a href="{{ $tautan[$b->id] }}" class="font-medium text-indigo-600 hover:underline">Unduh</a>
                                            <form method="POST" action="{{ route('berkas.hapus', $b) }}">
                                                @csrf
                                                @method('DELETE')
                                                <button class="font-medium text-red-600 hover:underline">Hapus</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-5 py-8 text-center text-slate-500">Belum ada berkas tersimpan.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <p class="text-xs text-slate-500">
                Tautan unduh berlaku {{ $menit }} menit; muat ulang halaman untuk tautan baru. Isi berkas disimpan di object storage S3, bukan di disk container.
            </p>
        </div>
    </div>
</x-app-layout>
