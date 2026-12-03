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
| 1 | `davin/kebutuhan-awal` | Baseline `docker stats` & `docs/kebutuhan.md` Bag. 1–3 | 1 commit | Anggota 1 (`a1/kebutuhan`) |
| 2 | `davin/kasus-inti` | Migrasi DB, Model, Controller Auth/Transaksi, Upload S3, `routes/kasus.php` | 2–4 commit | Anggota 1–4 (`web/` Fase 2) |
| 3 | `davin/observability-alert` | Update `alert-rules.yaml`, `slo-dashboard.json`, hitung SLO | 1 commit | Anggota 2 (`a2/postmortem-latihan`) & Anggota 3 (`a3/runbook`) |
| 4 | `davin/hardening-apache` | Tambah header HSTS & CSP di `web/docker/apache.conf` + ukur k6 | 1 commit | Anggota 3 (`a3/optimasi`) |
| 5 | `davin/kasus-event` | Job & Jadwal idempoten Kasus 10 (`SQS`) + ADR `0004` | 1–2 commit | Anggota 3 (`a3/arsitektur-final`) |
| 6 | `davin/tf-db-neon` | Folder Terraform `infra/db-neon/` (`kislerdm/neon`) | 1 commit | Anggota 4 (`a4/tf-backup-komponen`) |
| 7 | `davin/evaluasi-akhir` | `docs/evaluasi.md` & ADR `0005-strategi-dr.md` | 1 commit | Anggota 4 (Laporan & Slide UAS) |

---

## A. Sisa Checklist Fase 0 (Sebelum Anggota 1–4 Mulai PR)

1. **Invite 4 anggota** di GitHub `VinLvy/tb-kel10` → **Settings → Collaborators → Add people** (pastikan semua accept & aktifkan **2FA**).
2. **Aktifkan Ruleset `main`:** **Settings → Rules → Rulesets → New branch ruleset** → centang **Require a pull request before merging** dan **Require status checks to pass** (`build-test-deploy`).
3. **Lengkapi username GitHub & lapor PJ Matkul:** Nama dan NPM ke-4 anggota sudah tercantum (diurutkan NPM terbesar→terkecil). Setelah 4 teman mengirim Username GitHub masing-masing, perbarui tabel di [ROADMAP.md](../ROADMAP.md) & [README.md](../README.md) lewat PR, lalu laporkan nomor kelompok, NIM & nama setiap anggota, serta kasus (**Portal Berita Kampus**) ke PJ Matkul.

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
   - **GHCR & Render:** Pastikan package GHCR di GitHub diset **Public**. Buat `APP_KEY` via `docker compose run --rm --entrypoint php app artisan key:generate --show`. Buat Web Service Render dari image `ghcr.io/vinlvy/tb-kel10:<tag>`, isi env (`APP_KEY`, `APP_PEMILIK`, `APP_URL`, `DATABASE_URL`, `MIGRASI_SAAT_START=1`, `JALANKAN_WORKER=1`, `AWS_*`), Health Check `/health`.
   - **Auto-Deploy:** Tambahkan Secret `RENDER_DEPLOY_HOOK` & Variable `RENDER_ENABLED=true` di repo GitHub. Kirim URL Render ke **Anggota 1** (UptimeRobot) dan **Anggota 4** (`README.md`).

---

### Tahap 3 · Load Test Berat (`k6`) & Uji Pemulihan MTTR
*(Hanya di Codespaces/lokal — jangan tembak URL Render).*
1. Jalankan beban `50` & `100` VU ke rute kasus / `/api/...`:
   ```bash
   docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 -e RUTE=/tamu \
     grafana/k6:1.8.2 run --vus 50 --duration 1m - < tests/k6/uji.js
   ```
   *(Ulangi untuk `--vus 100`).*
2. Uji MTTR 3 kali: jalankan `bash tests/pantau.sh` di terminal 1, lalu di terminal 2 matikan DB 20 detik (`docker compose stop db`, tunggu, lalu `docker compose start db`). Catat waktu pulih dan kirim semua angka ke **Anggota 1** untuk `docs/pengujian.md`.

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
