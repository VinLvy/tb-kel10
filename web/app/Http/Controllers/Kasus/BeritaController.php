<?php

namespace App\Http\Controllers\Kasus;

use App\Http\Controllers\Controller;
use App\Jobs\KirimNotifikasi;
use App\Models\Kasus\Berita;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pengelolaan artikel dan unggah foto berita oleh penulis/redaksi (ber-login).
 * Foto disimpan ke object storage disk 's3' dengan nama acak buatan server.
 */
class BeritaController extends Controller
{
    public function kelola(Request $request): View
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $berita = Berita::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->get();

        return view('kasus.kelola', [
            'berita' => $berita,
            'kategoriDaftar' => Berita::KATEGORI,
        ]);
    }

    public function simpan(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'string', Rule::in(Berita::KATEGORI)],
            'ringkasan' => ['required', 'string', 'max:300'],
            'isi' => ['required', 'string', 'max:10000'],
            'status' => ['required', 'string', Rule::in(Berita::STATUS)],
            'foto' => [
                'bail',
                'nullable',
                'file',
                'max:2048',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
            ],
        ], [], [
            'judul' => 'judul berita',
            'kategori' => 'kategori',
            'ringkasan' => 'ringkasan',
            'isi' => 'isi berita',
            'status' => 'status terbit',
            'foto' => 'foto berita',
        ]);

        $fotoPath = null;
        $fotoNama = null;
        $fotoMime = null;

        $file = $request->file('foto');
        if ($file instanceof UploadedFile) {
            $stored = $file->store('berita/'.$user->id, 's3');
            abort_if($stored === false, 500, 'Gagal menyimpan foto berita');
            $fotoPath = $stored;
            $fotoNama = $this->namaTampil($file->getClientOriginalName());
            $fotoMime = (string) $file->getMimeType();
        }

        $berita = Berita::create([
            'user_id' => $user->id,
            'judul' => $data['judul'],
            'slug' => $this->buatSlugUnik($data['judul']),
            'kategori' => $data['kategori'],
            'ringkasan' => $data['ringkasan'],
            'isi' => $data['isi'],
            'status' => $data['status'],
            'foto_path' => $fotoPath,
            'foto_nama' => $fotoNama,
            'foto_mime' => $fotoMime,
            'diterbitkan_pada' => $data['status'] === 'terbit' ? now() : null,
        ]);

        if ($berita->status === 'terbit') {
            KirimNotifikasi::dispatch(
                "berita-terbit-{$berita->id}",
                'redaksi@kampus.test',
                "Berita baru terbit: {$berita->judul}",
            );
        }

        return redirect()->route('kasus.berita.kelola')
            ->with('status', 'Berita berhasil disimpan.');
    }

    public function edit(Request $request, Berita $berita): View
    {
        abort_unless($berita->user_id === $request->user()?->id, 404);

        return view('kasus.edit', [
            'berita' => $berita,
            'kategoriDaftar' => Berita::KATEGORI,
        ]);
    }

    public function perbarui(Request $request, Berita $berita): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user !== null && $berita->user_id === $user->id, 404);

        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'string', Rule::in(Berita::KATEGORI)],
            'ringkasan' => ['required', 'string', 'max:300'],
            'isi' => ['required', 'string', 'max:10000'],
            'status' => ['required', 'string', Rule::in(Berita::STATUS)],
            'foto' => [
                'bail',
                'nullable',
                'file',
                'max:2048',
                'mimes:jpg,jpeg,png',
                'mimetypes:image/jpeg,image/png',
            ],
        ], [], [
            'judul' => 'judul berita',
            'kategori' => 'kategori',
            'ringkasan' => 'ringkasan',
            'isi' => 'isi berita',
            'status' => 'status terbit',
            'foto' => 'foto berita',
        ]);

        $atribut = [
            'judul' => $data['judul'],
            'kategori' => $data['kategori'],
            'ringkasan' => $data['ringkasan'],
            'isi' => $data['isi'],
            'status' => $data['status'],
        ];

        if ($data['status'] === 'terbit' && $berita->diterbitkan_pada === null) {
            $atribut['diterbitkan_pada'] = now();
        }

        $file = $request->file('foto');
        if ($file instanceof UploadedFile) {
            $stored = $file->store('berita/'.$user->id, 's3');
            abort_if($stored === false, 500, 'Gagal menyimpan foto berita');
            $fotoLama = $berita->foto_path;
            if ($fotoLama !== null) {
                Storage::disk('s3')->delete($fotoLama);
            }
            $atribut['foto_path'] = $stored;
            $atribut['foto_nama'] = $this->namaTampil($file->getClientOriginalName());
            $atribut['foto_mime'] = (string) $file->getMimeType();
        }

        $sebelumnyaDraf = $berita->status !== 'terbit';
        $berita->update($atribut);

        if ($sebelumnyaDraf && $data['status'] === 'terbit') {
            KirimNotifikasi::dispatch(
                "berita-terbit-{$berita->id}",
                'redaksi@kampus.test',
                "Berita baru terbit: {$berita->judul}",
            );
        }

        return redirect()->route('kasus.berita.kelola')
            ->with('status', 'Berita berhasil diperbarui.');
    }

    public function hapus(Request $request, Berita $berita): RedirectResponse
    {
        abort_unless($berita->user_id === $request->user()?->id, 404);

        $fotoLama = $berita->foto_path;
        if ($fotoLama !== null) {
            Storage::disk('s3')->delete($fotoLama);
        }
        $berita->delete();

        return redirect()->route('kasus.berita.kelola')
            ->with('status', 'Berita berhasil dihapus.');
    }

    private function buatSlugUnik(string $judul): string
    {
        $dasar = Str::limit(Str::slug($judul), 160, '');
        if ($dasar === '') {
            $dasar = 'berita';
        }

        $slug = $dasar;
        while (Berita::query()->where('slug', $slug)->exists()) {
            $slug = $dasar.'-'.strtolower(Str::random(6));
        }

        return $slug;
    }

    private function namaTampil(string $asli): string
    {
        $nama = preg_replace('/[\x00-\x1F\x7F]/u', '', basename(str_replace('\\', '/', $asli))) ?? '';

        return Str::limit($nama !== '' ? $nama : 'foto-berita', 120, '');
    }
}
