<?php

namespace Database\Seeders;

use App\Models\Kasus\Berita;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Data contoh Kasus 10 (Portal Berita Kampus).
 * Tanpa Faker/Factory agar aman dijalankan di image produksi maupun lab.
 */
class KasusSeeder extends Seeder
{
    public function run(): void
    {
        $redaksi = User::firstOrCreate(
            ['email' => 'contoh@example.com'],
            ['name' => 'Redaksi Kampus', 'password' => Hash::make(Str::random(32))],
        );

        $artikel = [
            [
                'slug' => 'jadwal-uas-komputasi-awan-semester-ganjil-2026',
                'judul' => 'Jadwal Presentasi UAS Komputasi Awan Semester Ganjil 2026',
                'kategori' => 'Pengumuman',
                'ringkasan' => 'Presentasi Tugas Besar dan demo live layanan cloud dilaksanakan di laboratorium terpadu mulai pekan depan.',
                'isi' => "Seluruh kelompok mata kuliah Komputasi Awan diminta menyiapkan tautan repositori GitHub, URL demo live HTTPS, laporan maksimal 15 halaman, serta slide presentasi maksimal 12 halaman.\n\nSetiap kelompok akan menjalani 10 menit presentasi termasuk skenario gangguan terencana dan 5–10 menit sesi tanya jawab acak.",
                'status' => 'terbit',
                'diterbitkan_pada' => now()->subHours(2),
            ],
            [
                'slug' => 'mahasiswa-informatika-raih-juara-kompetisi-cloud-nasional',
                'judul' => 'Tim Mahasiswa Informatika Raih Juara Kompetisi Arsitektur Cloud Nasional',
                'kategori' => 'Prestasi',
                'ringkasan' => 'Rancangan arsitektur portal kampus tahan lonjakan trafik viral berhasil meraih peringkat pertama tingkat nasional.',
                'isi' => "Tim mahasiswa berhasil merancang sistem portal berita kampus berbasis kontainer dengan observabilitas OpenTelemetry, alerting Grafana, serta pemisahan jalur baca publik yang dapat di-cache.\n\nDewan juri mengapresiasi pengujian beban terukur menggunakan k6 dan analisis trade-off biaya yang transparan.",
                'status' => 'terbit',
                'diterbitkan_pada' => now()->subDays(1),
            ],
            [
                'slug' => 'seminar-keamanan-aplikasi-web-dan-uu-pdp',
                'judul' => 'Seminar Keamanan Aplikasi Web dan Kepatuhan UU PDP di Lingkungan Kampus',
                'kategori' => 'Kegiatan',
                'ringkasan' => 'Diskusi praktik DevSecOps, pemindaian kontainer Trivy, dan pengelolaan data pribadi bagi mahasiswa tingkat akhir.',
                'isi' => "Unit Pengembangan Teknologi Informasi kampus menyelenggarakan seminar terbuka mengenai praktik pengamanan aplikasi web modern.\n\nMateri mencakup pemindaian dependensi Composer, pencegahan kebocoran kredensial di repositori Git, serta kesiapan respons insiden menggunakan runbook.",
                'status' => 'terbit',
                'diterbitkan_pada' => now()->subDays(2),
            ],
            [
                'slug' => 'pembaruan-kalender-akademik-dan-registrasi-krs',
                'judul' => 'Pembaruan Kalender Akademik dan Jadwal Registrasi KRS Semester Genap',
                'kategori' => 'Akademik',
                'ringkasan' => 'Biro Administrasi Akademik merilis jadwal perwalian daring dan masa pengisian Kartu Rencana Studi bagi seluruh prodi.',
                'isi' => "Mahasiswa diharapkan melakukan konsultasi dengan dosen pembimbing akademik sebelum periode pengisian KRS ditutup.\n\nInformasi lengkap beserta panduan penggunaan portal akademik dapat diakses melalui kanal resmi kampus.",
                'status' => 'terbit',
                'diterbitkan_pada' => now()->subDays(3),
            ],
        ];

        foreach ($artikel as $item) {
            Berita::firstOrCreate(
                ['slug' => $item['slug']],
                $item + ['user_id' => $redaksi->id],
            );
        }
    }
}
