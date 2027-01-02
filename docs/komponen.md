# Daftar Komponen & Infrastruktur sebagai Kode (IaC) · Kelompok 10

> **Repo:** `VinLvy/tb-kel10` · **Kasus 10:** Portal Berita Kampus *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*  
> **Penyusun:** Ahmad Elifia Ashari (`25161562070` · GitHub `@ahmadelifia45-max`) · **Branch:** `uas/komponen-readme`  
> **Dokumen Acuan:** [infra/README.md](../infra/README.md) · [docs/arsitektur.md](arsitektur.md) · [docs/adr/0004-migrasi-compute-railway.md](adr/0004-migrasi-compute-railway.md) · [docs/keamanan.md](keamanan.md) · [docs/optimasi.md](optimasi.md) · [docker-compose.yml](../docker-compose.yml)  
> **Catatan Keamanan:** Dokumen ini tidak memuat secret, password produksi, token, `APP_KEY`, `DATABASE_URL` produksi, maupun isi `*.tfstate`. Kunci `test` dan `latihan` adalah kredensial dummy khusus lab lokal/CI.

---

## 1. Daftar Komponen Arsitektur

Seluruh komponen dipilih agar dapat dijalankan seragam di lingkungan lab (GitHub Codespaces / Docker Compose) maupun produksi (*public cloud*), serta portabel karena dikemas sebagai container OCI standar (`web/Dockerfile`).

| Lapisan | Komponen (Produksi) | Padanan Lab / Lokal | Konfigurasi & Peran Utama | Alasan Pemilihan |
| :--- | :--- | :--- | :--- | :--- |
| **Compute (Web & Worker)** | **Railway** (`https://tb-kel10-production.up.railway.app`, EU West, 1 replika) | Service `app`, `worker`, `scheduler` (`web/Dockerfile`, `php:8.4-apache` non-root `www-data`, `WORKERS=4`, OPcache) | Mode satu container (`JALANKAN_WORKER=1`, `MIGRASI_SAAT_START=1`), HTTPS otomatis (`301`), healthcheck `/health` *Passing* | Pengganti Render Free yang terblokir verifikasi kartu (lihat [ADR 0004](adr/0004-migrasi-compute-railway.md)). Mendukung `Dockerfile` OCI tanpa ubah kode dan menyediakan URL demo live HTTPS permanen. |
| **Database** | **Neon PostgreSQL 17** (`aws-ap-southeast-1`, endpoint *pooled* `?sslmode=require`) | Service `db` (`postgres:17-alpine`, volume `dbdata`, port `5432` internal saja) | Menyimpan tabel `users`, `berita`, `berkas`, `jobs`, `failed_jobs`, `notifikasi`, dan sesi/cache | Serverless PostgreSQL terkelola dengan *connection pooling*, backup/PITR otomatis, enkripsi transit TLS (`?sslmode=require`), dan kuota gratis untuk skala awal ([ADR 0002](adr/0002-database-terkelola.md)). |
| **Object Storage** | **Supabase Storage** (bucket privat S3-compatible, `ap-southeast-1`) | **Floci 2.4.0** (`http://floci:4566` dari compose / `http://localhost:4566` dari host, port `4566`) | Menyimpan berkas unggahan (`/berkas`) dan foto berita (`/berita/{id}/foto`) pada disk `s3` Laravel secara privat | Memisahkan objek biner (foto `~300 KB`) dari database agar backup DB tetap kecil dan cepat; akses berkas tetap melalui aplikasi/tautan bertanda tangan (tidak dibuka publik). |
| **Antrean & DLQ** | **Database Queue** (Railway mode 1 container) / rancangan target **AWS SQS + DLQ** | `QUEUE_CONNECTION=database` (default compose) atau `QUEUE_CONNECTION=sqs` ke **Floci 2.4.0** | Memproses job latar belakang `KirimNotifikasi` secara asinkron (`--tries=3`, *backoff* `[5, 30]` s) | Melepas tugas lambat dari siklus HTTP request sehingga waktu respons tetap cepat. Pada mode SQS, DLQ menangkap pesan yang membuat worker crash sebelum mencatat kegagalan di `failed_jobs`. |
| **Tugas Terjadwal (Scheduler)** | Proses `schedule:work` (via supervisord saat `JALANKAN_WORKER=1`) | Service `scheduler` (`php artisan schedule:work`) | Menjalankan `rekap:harian` sesuai cron `JADWAL_REKAP` (default `55 23 * * *`) | Mengotomatisasi rekap harian tanpa cron eksternal; dilindungi `withoutOverlapping()` dan `onOneServer()` di [web/routes/console.php](../web/routes/console.php). |
| **Load Balancer & Cache (Uji Skala)** | Rancangan target: CDN / reverse proxy di tepi | **Nginx `1.30-alpine`** ([deploy/compose/lb.yml](../deploy/compose/lb.yml), [nginx.conf](../deploy/compose/nginx.conf)) | `least_conn` + `proxy_cache` TTL `60 detik` khusus rute `publik` (`/berita`, `/tamu`); `BYPASS` bila ada cookie sesi | Terbukti memangkas `p95` `/berita` dari `862,20 ms` menjadi `3,56 ms` pada `100 VU` dan menjaga *failover* otomatis saat 1 replika berhenti ([docs/optimasi.md](optimasi.md)). |
| **CI/CD & Registry** | **GitHub Actions + GHCR** (`ghcr.io/vinlvy/tb-kel10:<sha7>`) | Eksekusi lokal via Docker Compose & skrip `tests/fungsional.sh` | [ci.yml](../.github/workflows/ci.yml): `composer audit`, `npm audit`, Semgrep `p/default`, `trivy config` + `trivy fs --scanners secret`, Larastan level 5, PHPUnit, build, uji fungsional, `trivy-action` (`CRITICAL`), push GHCR | Menjamin *fail-fast* sebelum build, pemindaian keamanan otomatis pada tiap PR/push, serta deploy menggunakan image yang sama persis dengan yang lolos uji. |
| **Observabilitas** | Monitor eksternal `/health` + log Railway | **OpenTelemetry + Grafana LGTM** (`grafana/otel-lgtm:0.37.0` di [deploy/compose/otel.yml](../deploy/compose/otel.yml)) | Grafana `13.2.3`, Tempo, Loki, Prometheus; alert `error rate 5xx > 5%` (UID `tb-error-5xx`) & dasbor SLO di `observability/` | *Trace*, *log*, dan metrik span (`traces_spanmetrics_calls_total`) tersimpan sebagai kode untuk deteksi insiden `≤ 2 menit` dan evaluasi SLO ([docs/runbook.md](runbook.md)). |

---

## 2. Antrean, Idempotensi, dan Penjadwalan

### 2.1 Job Antrean `KirimNotifikasi` & Idempotensi
Implementasi berada di [web/app/Jobs/KirimNotifikasi.php](../web/app/Jobs/KirimNotifikasi.php) dan dijalankan oleh worker `php artisan queue:work --tries=3`:

- **Mekanisme Idempotensi:** Setiap notifikasi membawa `$kunci` unik (contoh: `"tamu-15"`). Eksekusi dibungkus dalam satu `DB::transaction(...)` dengan pola *catat dulu, kirim kemudian* memakai `DB::table('notifikasi')->insertOrIgnore([...])`. Jika pesan terkirim ulang (worker mati di tengah jalan, *visibility timeout* habis, atau SQS *at-least-once delivery*), `insertOrIgnore` mengembalikan `0` dan job langsung dilewati sehingga notifikasi **tidak pernah terkirim ganda**.
- **Retry & Backoff:** Worker mencoba maksimal **`$tries = 3`** kali dengan jeda **`$backoff = [5, 30]` detik**. Bila tetap gagal lewat aplikasi, job dicatat di tabel `failed_jobs`.
- **Sinkronisasi Parameter SQS & DLQ:**
  - `visibility_timeout_seconds = 60` (`6×` estimasi durasi job `< 10 detik`), agar pesan tidak diambil worker kedua sebelum worker pertama selesai.
  - `maxReceiveCount = 5` (`> 3` percobaan worker), sehingga DLQ hanya menangkap pesan *poison pill* yang membuat proses worker mati mendadak sebelum sempat mencatat kegagalan di `failed_jobs`.
  - `message_retention_seconds = 1209600` (**14 hari**) pada DLQ untuk waktu investigasi dan pemulihan.

### 2.2 Penjadwalan (`rekap:harian`)
Didefinisikan di [web/routes/console.php](../web/routes/console.php):
- Perintah `Schedule::call(fn () => Artisan::call('rekap:harian'))` berjalan mengikuti variabel `JADWAL_REKAP` (format cron 5 kolom, default `55 23 * * *` pada timezone `APP_TIMEZONE`).
- Menggunakan `->withoutOverlapping()` agar eksekusi berikutnya tidak menumpuk bila proses sebelumnya belum selesai, dan `->onOneServer()` agar hanya satu instance scheduler yang menjalankan tugas saat replika lebih dari satu.
- Slot tambahan untuk modul kasus disiapkan lewat `web/routes/kasus-jadwal.php` bila diperlukan.

---

## 3. Dokumentasi IaC Terraform (`infra/`)

Folder `infra/` menggunakan provider `hashicorp/aws` (`~> 6.0`, terkunci di `6.74.0` melalui `.terraform.lock.hcl`) yang diarahkan ke endpoint emulator **Floci 2.4.0** (`http://localhost:4566`, region `ap-southeast-3` / Jakarta). Kredensial dummy (`AWS_ACCESS_KEY_ID=test`, `AWS_SECRET_ACCESS_KEY=test`) disuplai lewat *environment variable*, tidak pernah ditulis di berkas `.tf`.

### 3.1 `infra/storage-file/` — Object Storage Berkas Unggahan

| Aspek | Detail |
| :--- | :--- |
| **Berkas** | [main.tf](../infra/storage-file/main.tf) · [variables.tf](../infra/storage-file/variables.tf) · [outputs.tf](../infra/storage-file/outputs.tf) · `.terraform.lock.hcl` |
| **Resource (3)** | 1. `aws_s3_bucket.file` (`bucket = "tb-${var.nim}-berkas"`, `force_destroy = true` khusus lab Floci)<br>2. `aws_s3_bucket_public_access_block.file` (`block_public_acls`, `block_public_policy`, `ignore_public_acls`, `restrict_public_buckets` seluruhnya `true`)<br>3. `aws_s3_bucket_versioning.file` (`status = "Enabled"`, perbaikan `AWS-0090`) |
| **Variabel** | `nim` (`string`, wajib — diisi `25161562070`) |
| **Output** | `bucket` = `"tb-25161562070-berkas"` |
| **Integrasi Aplikasi** | `AWS_BUCKET=tb-25161562070-berkas` dan `AWS_DEFAULT_REGION=ap-southeast-3` |

> **Catatan `force_destroy = true`:** Hanya aman digunakan untuk bucket lab Floci agar `terraform destroy` tidak gagal `BucketNotEmpty` setelah uji unggah berkas. **Jangan** mengaktifkan `force_destroy = true` pada bucket produksi yang berisi data sungguhan.

### 3.2 `infra/antrean/` — Antrean SQS + Dead-Letter Queue (DLQ)

| Aspek | Detail |
| :--- | :--- |
| **Berkas** | [main.tf](../infra/antrean/main.tf) · [variables.tf](../infra/antrean/variables.tf) · [outputs.tf](../infra/antrean/outputs.tf) · `.terraform.lock.hcl` |
| **Resource (2)** | 1. `aws_sqs_queue.dlq` (`name = "antrean-${var.nim}-dlq"`, `message_retention_seconds = 1209600`, `sqs_managed_sse_enabled = true`)<br>2. `aws_sqs_queue.utama` (`name = "antrean-${var.nim}"`, `visibility_timeout_seconds = var.visibility_detik`, `sqs_managed_sse_enabled = true`, `redrive_policy` → `dlq.arn`, `maxReceiveCount = var.max_terima`) |
| **Variabel** | `nim` (`string`, wajib — `25161562070`) · `visibility_detik` (`number`, default `60`) · `max_terima` (`number`, default `5`) |
| **Output** | `antrean_url` = URL antrean utama *(known after apply)* · `dlq_arn` = ARN DLQ *(known after apply)* |
| **Integrasi Aplikasi** | `QUEUE_CONNECTION=sqs`, `SQS_QUEUE=antrean-25161562070`, `SQS_PREFIX` = `antrean_url` tanpa nama antrean |

### 3.3 Menyambungkan ke Aplikasi Lokal (`docker-compose.yml`)
Secara bawaan, `docker-compose.yml` membuat bucket `tb-berkas` dan (bila `QUEUE_CONNECTION=sqs`) antrean `antrean-tb` lewat `php artisan lab:siapkan`. Untuk menggunakan resource buatan Terraform dari Floci, sesuaikan env service `app`, `worker`, dan `scheduler`:

```yaml
AWS_BUCKET: tb-25161562070-berkas
SQS_QUEUE: antrean-25161562070
AWS_DEFAULT_REGION: ap-southeast-3
QUEUE_CONNECTION: sqs
```

---

## 4. Hasil Verifikasi IaC Terraform

Verifikasi dijalankan dengan **Terraform `v1.17.0`** (`windows_amd64`), provider **`hashicorp/aws v6.74.0 (signed by HashiCorp)`**, dan environment `TF_VAR_nim=25161562070`, `AWS_ACCESS_KEY_ID=test`, `AWS_SECRET_ACCESS_KEY=test`.

| Komponen | `terraform init` | `terraform validate` | `terraform plan` (Aktual) | Siklus `apply` → `plan` (*No changes*) → `destroy` |
| :--- | :--- | :--- | :--- | :--- |
| `infra/storage-file/` | **Berhasil** (`hashicorp/aws v6.74.0`) | `Success! The configuration is valid.` | **`Plan: 3 to add, 0 to change, 0 to destroy.`** (`+ bucket = "tb-25161562070-berkas"`) | *Belum dieksekusi di mesin lokal ini* — **Docker Desktop daemon tidak aktif**, sehingga Floci (`localhost:4566`) belum menyala. |
| `infra/antrean/` | **Berhasil** (`hashicorp/aws v6.74.0`) | `Success! The configuration is valid.` | **`Plan: 2 to add, 0 to change, 0 to destroy.`** (`+ antrean_url`, `+ dlq_arn`) | *Belum dieksekusi di mesin lokal ini* — **Docker Desktop daemon tidak aktif**, sehingga Floci (`localhost:4566`) belum menyala. |

### Ringkasan Output Nyata `terraform plan`

```text
=== infra/storage-file ===
Success! The configuration is valid.

  # aws_s3_bucket.file will be created (bucket = "tb-25161562070-berkas", force_destroy = true, region = "ap-southeast-3")
  # aws_s3_bucket_public_access_block.file will be created (semua blok publik = true)
  # aws_s3_bucket_versioning.file will be created (status = "Enabled")

Plan: 3 to add, 0 to change, 0 to destroy.

Changes to Outputs:
  + bucket = "tb-25161562070-berkas"

=== infra/antrean ===
Success! The configuration is valid.

  # aws_sqs_queue.dlq will be created (name = "antrean-25161562070-dlq", message_retention_seconds = 1209600, sqs_managed_sse_enabled = true)
  # aws_sqs_queue.utama will be created (name = "antrean-25161562070", visibility_timeout_seconds = 60, sqs_managed_sse_enabled = true)

Plan: 2 to add, 0 to change, 0 to destroy.

Changes to Outputs:
  + antrean_url = (known after apply)
  + dlq_arn     = (known after apply)
```

*(Output lengkap tersedia di bagian bawah [README.md](../README.md#contoh-output-terraform-plan).)*

### Perintah Verifikasi Lengkap di GitHub Codespaces / Lokal dengan Docker Aktif
Saat Docker / Floci aktif, jalankan siklus penuh tanpa pernah melakukan *commit* berkas state:

```bash
docker compose up -d --wait floci
export TF_VAR_nim=25161562070 AWS_ACCESS_KEY_ID=test AWS_SECRET_ACCESS_KEY=test

for dir in infra/storage-file infra/antrean; do
  terraform -chdir="$dir" init
  terraform -chdir="$dir" validate
  terraform -chdir="$dir" plan
  terraform -chdir="$dir" apply -auto-approve
  terraform -chdir="$dir" plan      # Diharapkan: No changes. Your infrastructure matches the configuration.
  docker run --rm -v "$PWD/$dir:/src" aquasec/trivy:0.76.0 config \
    --ignorefile /src/../../.trivyignore.yaml /src
  terraform -chdir="$dir" destroy -auto-approve
done
```

---

## 5. Keputusan Keamanan `trivy config`

Pemindaian konfigurasi dijalankan otomatis di pipeline CI ([.github/workflows/ci.yml](../.github/workflows/ci.yml#L43-L51)) menggunakan perintah:

```bash
docker run --rm -v "$PWD:/src" -w /src aquasec/trivy:0.76.0 \
  config --severity HIGH,CRITICAL --exit-code 1 --ignorefile .trivyignore.yaml .
```

> **Catatan eksekusi lokal:** Pada sesi verifikasi lokal ini, Docker Desktop daemon tidak aktif dan binary `trivy` tidak terpasang langsung di Windows, sehingga pemindaian `aquasec/trivy:0.76.0 config` tidak dijalankan ulang secara lokal. Status temuan di bawah merujuk pada hasil terverifikasi di [docs/keamanan.md](keamanan.md), [infra/README.md](../infra/README.md), dan [.trivyignore.yaml](../.trivyignore.yaml).

| Folder | ID Temuan | Tingkat | Deskripsi | Keputusan & Bukti |
| :--- | :--- | :---: | :--- | :--- |
| `infra/antrean/` | `AWS-0096` (×2) | **HIGH** | Antrean SQS utama & DLQ tanpa enkripsi *at-rest* | **Sudah diperbaiki:** ditambahkan `sqs_managed_sse_enabled = true` pada `aws_sqs_queue.dlq` dan `aws_sqs_queue.utama` di [infra/antrean/main.tf](../infra/antrean/main.tf). |
| `infra/storage-file/` | `AWS-0090` | **MEDIUM** | Bucket S3 tanpa *versioning* | **Sudah diperbaiki:** ditambahkan resource `aws_s3_bucket_versioning.file` (`status = "Enabled"`) di [infra/storage-file/main.tf](../infra/storage-file/main.tf). |
| `infra/storage-file/` | `AWS-0132` | **HIGH** | Bucket S3 tanpa enkripsi *customer managed key* (AWS KMS) | **Diterima untuk lab:** bucket hanya berada di emulator Floci tanpa data pribadi produksi; SSE-S3 bawaan cukup. Dikecualikan secara eksplisit di [.trivyignore.yaml](../.trivyignore.yaml) dan wajib ditinjau ulang bila migrasi ke AWS produksi. |
| `infra/storage-file/` | `AWS-0089` | **LOW** | Bucket S3 tanpa *access logging* | **Diterima untuk lab:** tidak ada bucket log terpisah pada Floci lokal; tidak memblokir CI karena filter `--severity HIGH,CRITICAL`. *Access logging* diterapkan pada rancangan target produksi. |

Dengan perbaikan di atas dan pengecualian terdokumentasi di `.trivyignore.yaml`, hasil gerbang CI `trivy config --severity HIGH,CRITICAL` adalah **0 temuan HIGH/CRITICAL**.

---

## 6. Kebijakan Hygiene State & Secret IaC

Sesuai [infra/.gitignore](../infra/.gitignore) dan aturan keamanan Panduan UAS Bagian 9:
- **Wajib di-commit:** `main.tf`, `variables.tf`, `outputs.tf`, `.terraform.lock.hcl`.
- **Dilarang keras di-commit:** `*.tfstate`, `*.tfstate.*`, `*.tfstate.backup`, `terraform.tfvars`, dan direktori `.terraform/`.
- Sebelum `git push`, selalu periksa `git status` agar tidak ada state atau kredensial ikut ter-stage.
