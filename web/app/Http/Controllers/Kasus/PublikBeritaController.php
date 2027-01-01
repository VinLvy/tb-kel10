<?php

namespace App\Http\Controllers\Kasus;

use App\Http\Controllers\Controller;
use App\Models\Kasus\Berita;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Halaman publik baca-saja dan API JSON untuk Portal Berita Kampus (Kasus 10).
 * Grup rute 'publik' tanpa sesi/cookie sehingga aman disimpan cache Nginx.
 */
class PublikBeritaController extends Controller
{
    public function daftar(Request $request): View
    {
        $kategori = $request->query('kategori');
        $kategoriAktif = is_string($kategori) && in_array($kategori, Berita::KATEGORI, true)
            ? $kategori
            : null;

        $kueri = Berita::query()
            ->with('penulis:id,name')
            ->where('status', 'terbit')
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id');

        if ($kategoriAktif !== null) {
            $kueri->where('kategori', $kategoriAktif);
        }

        return view('kasus.daftar', [
            'berita' => $kueri->limit(20)->get(),
            'kategoriDaftar' => Berita::KATEGORI,
            'kategoriAktif' => $kategoriAktif,
        ]);
    }

    public function detail(Berita $berita): View
    {
        abort_unless($berita->status === 'terbit', 404);
        $berita->load('penulis:id,name');

        return view('kasus.detail', [
            'berita' => $berita,
        ]);
    }

    public function foto(Berita $berita): StreamedResponse
    {
        $path = $berita->foto_path;
        abort_unless($berita->status === 'terbit' && $path !== null, 404);
        abort_unless(Storage::disk('s3')->exists($path), 404);

        return Storage::disk('s3')->response(
            $path,
            $berita->foto_nama ?? 'foto-berita',
            [
                'Content-Type' => $berita->foto_mime ?? 'application/octet-stream',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }

    public function apiDaftar(Request $request): JsonResponse
    {
        $kategori = $request->query('kategori');
        $kategoriAktif = is_string($kategori) && in_array($kategori, Berita::KATEGORI, true)
            ? $kategori
            : null;

        $kueri = Berita::query()
            ->with('penulis:id,name')
            ->where('status', 'terbit')
            ->orderByDesc('diterbitkan_pada')
            ->orderByDesc('id');

        if ($kategoriAktif !== null) {
            $kueri->where('kategori', $kategoriAktif);
        }

        $daftar = $kueri->limit(20)->get()->map(fn (Berita $b) => [
            'id' => $b->id,
            'judul' => $b->judul,
            'slug' => $b->slug,
            'kategori' => $b->kategori,
            'ringkasan' => $b->ringkasan,
            'penulis' => $b->penulis->name ?? 'Redaksi',
            'ada_foto' => $b->foto_path !== null,
            'foto_url' => $b->foto_path !== null ? route('kasus.berita.foto', $b) : null,
            'diterbitkan_pada' => $b->diterbitkan_pada?->toIso8601String(),
        ]);

        return response()->json([
            'total' => $daftar->count(),
            'data' => $daftar,
        ]);
    }

    public function statusSesi(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'masuk' => $user !== null,
            'nama' => $user?->name,
        ])->header('Cache-Control', 'private, no-store');
    }

    public function apiDetail(Berita $berita): JsonResponse
    {
        abort_unless($berita->status === 'terbit', 404);
        $berita->load('penulis:id,name');

        return response()->json([
            'id' => $berita->id,
            'judul' => $berita->judul,
            'slug' => $berita->slug,
            'kategori' => $berita->kategori,
            'ringkasan' => $berita->ringkasan,
            'isi' => $berita->isi,
            'penulis' => $berita->penulis->name ?? 'Redaksi',
            'ada_foto' => $berita->foto_path !== null,
            'foto_url' => $berita->foto_path !== null ? route('kasus.berita.foto', $berita) : null,
            'diterbitkan_pada' => $berita->diterbitkan_pada?->toIso8601String(),
        ]);
    }
}
