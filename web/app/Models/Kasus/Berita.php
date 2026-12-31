<?php

namespace App\Models\Kasus;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Artikel berita untuk Kasus 10 (Portal Berita Kampus).
 *
 * @property int $id
 * @property int $user_id
 * @property string $judul
 * @property string $slug
 * @property string $kategori
 * @property string $ringkasan
 * @property string $isi
 * @property string $status
 * @property ?string $foto_path
 * @property ?string $foto_nama
 * @property ?string $foto_mime
 * @property ?\Illuminate\Support\Carbon $diterbitkan_pada
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 * @property-read ?User $penulis
 */
class Berita extends Model
{
    public const KATEGORI = [
        'Akademik',
        'Kegiatan',
        'Prestasi',
        'Pengumuman',
        'Kampus',
    ];

    public const STATUS = [
        'terbit',
        'draf',
    ];

    protected $table = 'berita';

    protected $fillable = [
        'user_id',
        'judul',
        'slug',
        'kategori',
        'ringkasan',
        'isi',
        'status',
        'foto_path',
        'foto_nama',
        'foto_mime',
        'diterbitkan_pada',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'diterbitkan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function penulis(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
