<?php

namespace Tests\Feature\Kasus;

use App\Jobs\KirimNotifikasi;
use App\Models\Kasus\Berita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BeritaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
    }

    private function unggahan(string $nama, string $isi): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'uji-berita');
        file_put_contents($path, $isi);

        return new UploadedFile($path, $nama, null, null, true);
    }

    private function png(string $nama): UploadedFile
    {
        $isi = (string) base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJ'
            .'AAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==');

        return $this->unggahan($nama, $isi);
    }

    public function test_tamu_tidak_boleh_mengelola_berita(): void
    {
        $this->get('/berita/kelola')->assertRedirect('/login');
        $this->post('/berita', [
            'judul' => 'Uji Tanpa Login',
            'kategori' => 'Kampus',
            'ringkasan' => 'Ringkasan',
            'isi' => 'Isi berita',
            'status' => 'terbit',
        ])->assertRedirect('/login');
    }

    public function test_redaksi_menerbitkan_berita_dengan_foto_tampil_di_publik_dan_api(): void
    {
        Queue::fake();
        $user = User::factory()->create(['name' => 'Tim Redaksi']);

        $this->actingAs($user)->post('/berita', [
            'judul' => 'Pembukaan Wisuda Sarjana 2026',
            'kategori' => 'Kegiatan',
            'ringkasan' => 'Rangkaian prosesi wisuda diselenggarakan di gedung utama kampus.',
            'isi' => 'Sebanyak 450 mahasiswa mengikuti prosesi wisuda dengan lancar.',
            'status' => 'terbit',
            'foto' => $this->png('../../etc/liputan wisuda.png'),
        ])->assertRedirect('/berita/kelola')->assertSessionHasNoErrors();

        $berita = Berita::query()->firstOrFail();
        $this->assertNotNull($berita->foto_path);
        Storage::disk('s3')->assertExists($berita->foto_path);
        $this->assertSame('liputan wisuda.png', $berita->foto_nama);
        $this->assertStringStartsWith("berita/{$user->id}/", $berita->foto_path);
        $this->assertStringNotContainsString('liputan', $berita->foto_path);
        Queue::assertPushed(KirimNotifikasi::class);

        $responDaftar = $this->get('/berita')
            ->assertOk()
            ->assertSee('Pembukaan Wisuda Sarjana 2026')
            ->assertHeader('Cache-Control', 'max-age=60, public');
        $this->assertCount(0, $responDaftar->headers->getCookies());

        $this->get('/berita/'.$berita->slug)
            ->assertOk()
            ->assertSee('Sebanyak 450 mahasiswa mengikuti prosesi wisuda dengan lancar.')
            ->assertHeader('Cache-Control', 'max-age=60, public');

        $this->get('/berita/'.$berita->id.'/foto')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->getJson('/api/berita')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.judul', 'Pembukaan Wisuda Sarjana 2026')
            ->assertJsonPath('data.0.ada_foto', true);

        $this->getJson('/api/berita/'.$berita->id)
            ->assertOk()
            ->assertJsonPath('judul', 'Pembukaan Wisuda Sarjana 2026');
    }

    public function test_berkas_php_berkedok_png_ditolak(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/berita', [
            'judul' => 'Uji Foto Berbahaya',
            'kategori' => 'Kampus',
            'ringkasan' => 'Ringkasan',
            'isi' => 'Isi berita',
            'status' => 'terbit',
            'foto' => $this->unggahan('jahat.png', '<?php system($_GET["c"]);'),
        ])->assertSessionHasErrors('foto');

        $this->assertDatabaseCount('berita', 0);
    }

    public function test_berita_draf_tersembunyi_dari_publik_dan_api(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/berita', [
            'judul' => 'Draf Internal Kampus',
            'kategori' => 'Pengumuman',
            'ringkasan' => 'Belum siap tayang',
            'isi' => 'Isi draf',
            'status' => 'draf',
            'foto' => $this->png('draf.png'),
        ])->assertRedirect('/berita/kelola');

        $berita = Berita::query()->firstOrFail();

        $this->get('/berita')->assertOk()->assertDontSee('Draf Internal Kampus');
        $this->get('/berita/'.$berita->slug)->assertNotFound();
        $this->get('/berita/'.$berita->id.'/foto')->assertNotFound();
        $this->getJson('/api/berita/'.$berita->id)->assertNotFound();
    }

    public function test_filter_kategori_dan_kepemilikan_edit_hapus(): void
    {
        $pemilik = User::factory()->create();
        $lain = User::factory()->create();

        $this->actingAs($pemilik)->post('/berita', [
            'judul' => 'Juara Cloud Nasional',
            'kategori' => 'Prestasi',
            'ringkasan' => 'Tim kampus raih peringkat pertama.',
            'isi' => 'Detail prestasi mahasiswa.',
            'status' => 'terbit',
            'foto' => $this->png('piala.png'),
        ])->assertRedirect('/berita/kelola');

        $berita = Berita::query()->firstOrFail();
        $fotoLama = (string) $berita->foto_path;

        $this->get('/berita?kategori=Prestasi')->assertOk()->assertSee('Juara Cloud Nasional');
        $this->get('/berita?kategori=Akademik')->assertOk()->assertDontSee('Juara Cloud Nasional');

        $this->actingAs($lain)->get('/berita/'.$berita->id.'/edit')->assertNotFound();
        $this->actingAs($lain)->delete('/berita/'.$berita->id)->assertNotFound();

        $this->actingAs($pemilik)->put('/berita/'.$berita->id, [
            'judul' => 'Juara Cloud Nasional 2026',
            'kategori' => 'Prestasi',
            'ringkasan' => 'Ringkasan diperbarui.',
            'isi' => 'Isi diperbarui.',
            'status' => 'terbit',
        ])->assertRedirect('/berita/kelola');

        $this->assertDatabaseHas('berita', ['id' => $berita->id, 'judul' => 'Juara Cloud Nasional 2026']);

        $this->actingAs($pemilik)->delete('/berita/'.$berita->id)->assertRedirect('/berita/kelola');
        $this->assertDatabaseCount('berita', 0);
        Storage::disk('s3')->assertMissing($fotoLama);
    }

    public function test_input_tidak_valid_ditolak_dengan_error_validasi(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->postJson('/berita', [
            'judul' => ['x'],
            'kategori' => 'TidakAda',
            'ringkasan' => '',
            'isi' => '',
            'status' => 'asing',
        ])->assertStatus(422)->assertJsonValidationErrors(['judul', 'kategori', 'ringkasan', 'isi', 'status']);
    }

    public function test_status_sesi_membedakan_tamu_dan_pengguna_masuk(): void
    {
        $this->getJson('/berita/status-sesi')
            ->assertOk()
            ->assertJson(['masuk' => false, 'nama' => null]);

        $user = User::factory()->create(['name' => 'Redaksi Uji']);

        $this->actingAs($user)->getJson('/berita/status-sesi')
            ->assertOk()
            ->assertJson(['masuk' => true, 'nama' => 'Redaksi Uji']);
    }
}
