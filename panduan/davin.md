# Panduan Step-by-Step — Davin (Lead & Teknis Inti)

> **Peran:** Memegang bagian tersulit (fondasi DB/Auth/Transaksi/S3 Kasus 10, Deploy Cloud Neon/Supabase/Render, Alert/SLO, Hardening Apache, Kubernetes + HPA + Linkerd, Job/Scheduler SQS, Terraform Neon, Uji Ketahanan & Evaluasi Well-Architected) dan membuka jalan di `main` agar Anggota 1–4 tinggal menyusul dengan nyaman.

> **Penting — Apakah Davin Commit Langsung di `main`?**  
> **TIDAK.** Kamu juga **wajib** bekerja lewat branch `davin/...` lalu membuat **Pull Request (PR)** ke `main`:
> 1. Ruleset `main` memblokir push langsung ke `main`.
> 2. Setiap PR otomatis dicek oleh CI `build-test-deploy` sebelum masuk `main` (dan baru saat merge ke `main`, CI mem-push image GHCR & memicu deploy Render).
> 3. Riwayat PR milikmu juga menjadi bukti kontribusi resmi di penilaian dosen.

### Ringkasan Branch Davin

| Urutan | Nama Branch | Isi Pekerjaan | Minimal Commit | Membuka Jalan Untuk |
|---|---|---|---|---|
| 1 | `davin/kebutuhan-awal` | Baseline `docker stats` & `docs/kebutuhan.md` Bag. 1–3 (format P9 B.1–B.3) | 1–2 commit (PR #8, #9 ✅) | Anggota 1 (`a1/kebutuhan`) |
| 2 | `davin/persiapan-p9-p10` | Lengkapi username, Aplikasi Dasar di `README.md`, selaraskan `ROADMAP.md` & `panduan/` | 1 commit | Semua (P9 & P10) |
| 3 | `uji/health-rusak` | Simulasi PR merah P10 B.6 (ditutup tanpa merge) | 1 commit (Close PR) | Bukti P10 B.6 |
| 4 | `davin/kasus-inti` | Migrasi DB, Model, Controller Auth/Transaksi, Upload S3, `routes/kasus.php` | 2–4 commit | Anggota 1–4 (`web/` Fase 2) |
| 3 | `davin/observability-alert` | Update `alert-rules.yaml`, `slo-dashboard.json`, hitung SLO | 1 commit | Anggota 2 (`a2/postmortem-latihan`) & Anggota 3 (`a3/runbook`) |
| 4 | `davin/hardening-apache` | Tambah header HSTS & CSP di `web/docker/apache.conf` + ukur k6 | 1 commit | Anggota 3 (`a3/optimasi`) |
| 5 | `davin/kasus-event` | Job & Jadwal idempoten Kasus 10 (`SQS`) + ADR `0004` | 1–2 commit | Anggota 3 (`a3/arsitektur-final`) |
| 6 | `davin/tf-db-neon` | Folder Terraform `infra/db-neon/` (`kislerdm/neon`) | 1 commit | Anggota 4 (`a4/tf-backup-komponen`) |
| 7 | `davin/evaluasi-akhir` | `docs/evaluasi.md` & ADR `0005-strategi-dr.md` | 1 commit | Anggota 4 (Laporan & Slide UAS) |

---

## A. Sisa Checklist Fase 0 (Sebelum Anggota 1–4 Mulai PR)

1. **Invite 4 anggota** di GitHub `VinLvy/tb-kel10` → **Settings → Collaborators → Add people** (pastikan semua accept, aktifkan **2FA**, dan ambil **screenshot Collaborators** untuk laporan P9 A.3).
2. **Aktifkan Ruleset `main`:** **Settings → Rules → Rulesets → New branch ruleset** → centang **Require a pull request before merging** (`Required approvals: 1`), **Restrict deletions**, **Block force pushes**, dan **Require status checks to pass** (`build-test-deploy`). Ambil **screenshot ruleset** + bukti penolakan push langsung ke `main` (P10 A.3).
3. **Username GitHub & lapor PJ Matkul:** Username GitHub seluruh anggota (termasuk `@ulin-26` untuk Anggota 3) sudah lengkap di [ROADMAP.md](../ROADMAP.md) & [README.md](../README.md); pastikan kelompok + kasus (**Portal Berita Kampus**) sudah tercatat di PJ Matkul.
4. **Wajib review PR teman:** Selama anggota lain membuka PR di P9 dan P10, kamu wajib ikut me-review (**Approve**) minimal 1 PR teman.

---

## B. Alur Eksekusi Davin (Boleh Dikerjakan Lebih Cepat / Paralel)

### Tahap 1 · Baseline & Fondasi `docs/kebutuhan.md`
1. Jalankan starter di Codespace, catat metrik awal (`docker stats --no-stream` & waktu respon `curl -w "%{time_total}\n"`).
2. Buat branch `davin/kebutuhan-awal`, tulis `docs/kebutuhan.md` **Bagian 1–3** (latar belakang Kasus 10, pola beban, asumsi ukuran request/DB, dan tabel kapasitas **1.000 & 10.000 pengguna**).
3. Merge ke `main` → kabari **Anggota 1** untuk melanjutkan Bagian 4–5. *(Sementara itu Anggota 2, 3, 4 sudah bisa jalan paralel di `keputusan.md`, `arsitektur.md`, dan `adr/`).*

---

### Tahap 2 · Fondasi Modul Kasus 10 + Deploy Live Cloud *(Membuka Jalan Pengerjaan Anggota 1–4 di `web/`)*
1. Buat branch `davin/kasus-inti` dan ikuti aturan ketat [web/KASUS.md](../web/KASUS.md):
   - **Migrasi:** `web/database/migrations/2026_12_01_000001_*.php` (awalan tanggal wajib setelah `2026_11_23_000003`, nama tabel tidak boleh bentrok dengan tabel starter).
   - **Model:** `web/app/Models/Kasus/*.php` (`namespace App\Models\Kasus;`).
   - **Controller & Form Ber-login:** `web/app/Http/Controllers/Kasus/KasusController.php` + view di `web/resources/views/kasus/` (`x-app-layout`, `@csrf`, validasi input, transaksi DB anti-bentrok, dan fitur unggah/unduh berkas kasus ke disk `s3` mengikuti `BerkasController`).
   - **Rute dasar:** `web/routes/kasus.php` untuk grup `web` + `auth` (jangan pakai closure agar `route:cache` sukses).
2. Uji di Codespace:
   ```bash
   docker compose up -d --build --wait
   bash tests/fungsional.sh
   docker compose run --rm --build uji
   docker compose run --rm uji vendor/bin/phpstan analyse --memory-limit=1G
   ```
3. Merge `davin/kasus-inti` ke `main` → beritahu **Anggota 1–4** bahwa mereka sudah boleh `git pull origin main` dan langsung mengerjakan PR paralel mereka (`daftar.blade.php` + API, `menu`/`dasbor` + `kasus.sh`, `KasusTest.php`, `KasusSeeder.php`).
4. **Deploy Cloud Gratis (Neon + Supabase + Render):**
   - **Neon:** Buat project PostgreSQL 17 → salin connection string **pooled** (`?sslmode=require`).
   - **Supabase Storage:** Buat bucket **Private** → ambil `Endpoint`, `Region`, dan `S3 Access Key`.
   - **GHCR & Render:** Pastikan package GHCR di GitHub diset **Public** (**screenshot halaman paket P10 B.5**). Buat `APP_KEY` via `docker compose run --rm --entrypoint php app artisan key:generate --show`. Buat Web Service Render dari image `ghcr.io/vinlvy/tb-kel10:<tag>`, isi env (`APP_KEY`, `APP_PEMILIK`, `APP_URL`, `DATABASE_URL`, `MIGRASI_SAAT_START=1`, `JALANKAN_WORKER=1`, `AWS_*`), Health Check `/health` (**screenshot halaman service dengan nilai env disamarkan, P10 C.2**).
   - **Auto-Deploy & Bukti P10 (B.4, B.6, C.4–C.6):**
     - Tambahkan Secret `RENDER_DEPLOY_HOOK` (**screenshot daftar secret P10 C.4**) & Variable `RENDER_ENABLED=true` di repo GitHub.
     - Ambil **screenshot tab Actions** untuk run PR (step Push/Deploy dilewati) dan run `main` hijau penuh (B.4), serta log step Deploy + tab Events Render (C.5).
     - **Bukti P10 C.6:** Isi 3 nama di aplikasi Render → picu re-deploy lewat PR kecil (mis. rapikan `README.md`) → **screenshot sebelum & sesudah** yang membuktikan data tetap tersimpan di Neon.
     - **Bukti P10 B.6 (Simulasi PR Rusak):** Buat branch `uji/health-rusak`, ubah sementara rute `/health` atau gagalkan cek test di `tests/fungsional.sh`, push & buka PR → tunggu step `Test` **merah** & tombol merge terkunci (**screenshot run merah**), lalu **Close pull request (jangan di-merge)** dan hapus branch-nya.
     - Kirim URL Render ke **Anggota 1** (UptimeRobot) dan **Anggota 4** (`README.md` & uji `pantau.sh`).

---

### Tahap 3 · Koordinasi & Penulisan Utama P10 *(Davin Pegang Porsi Berat agar Teman Hemat Token)*
*(Hanya di Codespaces/lokal untuk beban berat — jangan menembak URL Render dengan k6).*
1. **Siapkan draf `docs/pengujian.md` (Tabel 1) untuk Anggota 1:** Turunkan kriteria lulus berangka dari `docs/kebutuhan.md` Bag. 4 (pastikan batas `p95` selaras dengan `tests/k6/uji.js`), kirim draf Tabel 1 ke **Anggota 1** agar dia cukup merge PR `a1/pengujian-awal` **sebelum** uji D.2–F dimulai.
2. **Bagian B.3–B.6 & C.1–C.6 sudah di tangan Davin:**
   - Ambil screenshot `docker compose up -d --build --wait` + `curl -fsS localhost:8080/health` (B.3), tab Actions run PR & run `main` (B.4), paket GHCR Public (B.5).
   - Setup Neon, Supabase Storage, Web Service Render, secret `RENDER_DEPLOY_HOOK`, dan `RENDER_ENABLED=true` (C.1–C.5).
   - Jalankan PR simulasi rusak `uji/health-rusak` (B.6: merah di Test lalu **Close pull request** tanpa merge).
   - Isi 3 nama di Render sebelum & sesudah PR kecil `a4/update-url-render` milik Anggota 4 untuk bukti **C.6** (data tetap ada di Neon).
3. **Koordinasikan eksekusi ringan teman (perintah sudah siap copy-paste di panduan masing-masing):**
   - **Anggota 1:** Pasang UptimeRobot ke `<URL_RENDER>/health` (24–48 jam lalu **Pause**), hitung uptime (F.1–F.2).
   - **Anggota 2:** Jalankan `curl` D.2–D.3 & `tests/fungsional.sh` + 1 PR kecil `a2/uji-f04` (tambah/catat cek eksplisit `nama[]=x`).
   - **Anggota 3:** Buat 1 PR kecil `a3/k6-threshold` (jika perlu selaraskan `tests/k6/uji.js` dengan Tabel 1), lalu jalankan `k6` 1/25/50/100 VU ke `http://app:8080` + buat grafik `p95 vs VU` (E.1–E.4).
   - **Anggota 4:** Jalankan uji pulih DB mati 3× (`bash tests/pantau.sh` + `docker compose stop/start db`) & pantau *Manual Deploy* Render (F.3), lalu buka PR `a4/update-url-render` mengisi URL Render di `README.md`.
4. **Susun draf akhir `docs/pengujian.md`:** Setelah seluruh angka & screenshot dari Anggota 1–4 masuk, bantu susunkan draf **Tabel L, Tabel 2–6, dan 6 jawaban diskusi G.2** yang dikaitkan dengan bukti angka kelompok, lalu kirim ke **Anggota 1** untuk di-commit pada PR `a1/pengujian` (sebelum **Anggota 4** kompilasi `Kelompok10_Praktikum10.pdf`).

---

### Tahap 4 · Observabilitas Individu (`25161562074`), Alert Rules & Uji Firing
1. Jalankan stack OTel dengan NIM `25161562074`:
   ```bash
   export NIM=25161562074 COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
   docker compose up -d --build --wait
   ```
   Jalankan `tests/k6/uji-otel.js` (`WORKERS=1` vs `4`) dan simpan screenshot Grafana untuk `Lembar Individu.docx`.
2. Buat branch `davin/observability-alert`:
   - Update `observability/alert-rules.yaml` (`runbook_url` → `docs/runbook.md` atau URL repo) dan `observability/slo-dashboard.json` (sesuaikan rute kasus).
   - Hitung target SLO, error budget 30 hari, & burn rate.
   - Matikan `db` sebentar saat k6 jalan untuk memverifikasi alert berubah **Firing** dan catat waktu deteksinya. Merge PR ke `main`.

---

### Tahap 5 · Keamanan Berat, Hardening Apache & Lab Kubernetes (`kind` + HPA + Linkerd)
1. Kumpulkan output scan dari CI / Docker (`Semgrep`, `Larastan level 5`, `trivy image`) dan jelaskan `.trivyignore.yaml` & `trivy-secret.yaml` ke **Anggota 2** untuk `docs/keamanan.md`.
2. Buat branch `davin/hardening-apache`:
   - Tambahkan header `Strict-Transport-Security` dan `Content-Security-Policy` di `web/docker/apache.conf`.
   - Ukur ulang k6 (`uji.js` / `uji-maks.js`) untuk membuktikan performa tidak turun, kirim angka sebelum vs sesudah ke **Anggota 3** (`docs/optimasi.md`). Merge ke `main`.
3. Jalankan lab **Kubernetes (`kind`) + HPA + Linkerd** menggunakan manifest `deploy/k8s/*.yaml` (namespace `nim-25161562074`), buat `Secret tb-kunci`, uji scaling HPA & mesh. *(Menjalankan di K8s/mesh berpeluang mendapat nilai tambah maks. +5).*

---

### Tahap 6 · Event-Driven Kasus (`SQS`), Terraform `infra/db-neon/` & Ansible
1. Buat branch `davin/kasus-event`:
   - Tambahkan Job idempoten dengan retry/backoff di `web/app/Jobs/Kasus/*.php` (implementasi `ShouldQueue` + `ShouldBeUnique`), Command di `web/app/Console/Commands/Kasus/`, dan jadwal di `web/routes/kasus-jadwal.php`.
   - Uji dengan Floci SQS: `QUEUE_CONNECTION=sqs docker compose up -d --wait`.
   - Tulis `docs/adr/0004-antrean-asinkron.md` dan merge PR ke `main`.
2. Buat branch `davin/tf-db-neon`:
   - Buat folder `infra/db-neon/` memakai provider `kislerdm/neon` (tanpa menyimpan API key Neon di repo; masukkan lewat env `NEON_API_KEY` atau `terraform.tfvars` yang di-gitignore).
   - Jalankan `terraform init`, `validate`, `plan`, `apply`, `plan` ulang (*No changes*), `trivy config`, `destroy`.
   - Simpan contoh output `terraform plan` (kirim ke **Anggota 4** untuk `README.md`) dan bukti untuk `Lembar Individu.docx`. Merge PR ke `main`.
3. Kerjakan lab Ansible sesuai modul praktikum.

---

### Tahap 7 · Uji Backup-Restore, Gladi Gangguan & Evaluasi Final
1. Uji `pg_dump` dan `pg_restore` ke database baru, pastikan seluruh baris data Kasus 10 pulih utuh.
2. Pimpin gladi bersih skenario gangguan (±3 menit) bersama ke-4 teman: matikan/pause DB atau restart container → tunjukkan deteksi via alert/trace/uptime → pulihkan sesuai `docs/runbook.md` → catat waktu pulih (serahkan kronologi ke **Anggota 1** untuk `docs/postmortem.md`).
3. Buat branch `davin/evaluasi-akhir`:
   - Tulis `docs/evaluasi.md` (analisis SPOF, hitung ketersediaan, RPO/RTO, evaluasi jujur 6 pilar Well-Architected, biaya, trade-off).
   - Tulis `docs/adr/0005-strategi-dr.md` (strategi Disaster Recovery).
   - Merge PR ke `main`.
4. Lakukan pengecekan akhir bersama (link valid, diagram sesuai kode, bebas sisa teks AI, bebas plagiat < 50%) dan briefing tanya jawab acak sebelum presentasi UAS.
