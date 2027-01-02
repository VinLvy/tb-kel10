# tb-kel10 — Tugas Besar Komputasi Awan

**Kelompok 10** · **Kasus 10:** Portal Berita Kampus *(artikel & foto; sesekali satu berita dibaca puluhan ribu orang)* · **Basis Aplikasi:** Laravel 13 (PHP 8.4) + PostgreSQL 17 (`hannyprastya/tb-laravel`)

> **URL Demo Live:** [https://tb-kel10-production.up.railway.app](https://tb-kel10-production.up.railway.app) *(Railway EU West, HTTPS, healthcheck `/health` Passing — lihat [ADR 0004](docs/adr/0004-migrasi-compute-railway.md))*  
> **Dokumentasi Proyek (`docs/`):** [Kebutuhan](docs/kebutuhan.md) · [Keputusan](docs/keputusan.md) · [Arsitektur](docs/arsitektur.md) · [ADR 0001–0004](docs/adr/) · [Pengujian](docs/pengujian.md) · [Runbook](docs/runbook.md) · [Postmortem](docs/postmortem.md) · [Keamanan](docs/keamanan.md) · [Optimasi](docs/optimasi.md) · [Komponen & IaC](docs/komponen.md) · Biaya *(menunggu PR `docs/biaya.md`)* · Evaluasi *(menunggu PR `docs/evaluasi.md`)*  
> **Panduan Modul Kasus:** [web/KASUS.md](web/KASUS.md) · **Infrastruktur IaC:** [infra/README.md](infra/README.md)

---

## Aplikasi Dasar

Buku tamu dasar mengacu pada repo [cc-25161562074-app](https://github.com/VinLvy/cc-25161562074-app) milik Davin Putra Fibrian (`25161562074`) yang sudah lengkap dengan `Dockerfile` multi-stage, `docker-compose.yml` (P7), serta manifest Kubernetes di `k8s/` yang berjalan di `kind` (P8), lalu diselaraskan ke starter resmi Tugas Besar `hannyprastya/tb-laravel` (dengan manifest Kubernetes terstruktur di `deploy/k8s/`). Aplikasi ini dipilih karena struktur container dan konfigurasinya paling rapi, sudah memenuhi kontrak cloud dasar (`/health`, `/healthz`, `DATABASE_URL`, port `$PORT`), serta menyediakan antrean, object storage S3, dan slot modul `Kasus/` yang sesuai untuk pengembangan Portal Berita Kampus.

---

## Anggota Kelompok 10

| Peran | Nama Lengkap | NIM | Username GitHub | Fokus Utama |
|-------|--------------|-----|-----------------|-------------|
| **Davin** | Davin Putra Fibrian | 25161562074 | `@VinLvy` | Lead Architect, Core Kasus 10, Deploy Cloud, Hardening, K8s, SQS, TF Neon |
| **Anggota 1** | Ahmad Elifia Ashari | 25161562070 | `@ahmadelifia45-max` | Kebutuhan, Publik/API Kasus, Uptime & Pengujian, TF `storage-file`, Postmortem |
| **Anggota 2** | Irene Patrisia Putri A.P | 25161562040 | `@irenepatrisiastudent-web` | Keputusan Cloud, Menu/Dasbor & `kasus.sh`, Keamanan, LB Nginx, TF `antrean`, Jaringan |
| **Anggota 3** | Zulfa Ulin Nuha | 25161562015 | `@zulfaulin-nuha` | Arsitektur C4, Uji `k6` & PHPUnit, Runbook, Diagram Final UAS |
| **Anggota 4** | Jessica Mutiara Indah Sari Kasea | 25161562005 | `@jessicamutiarakasea-ubhi` | 3 ADR Awal, Seeder & `README.md`, Biaya, TF `storage-backup`, Komponen, Laporan & Slide |

---

## Isi Starter & Kontrak Aplikasi

Starter ini menjaga kontrak aplikasi untuk cloud & pengujian: HTTP di port `$PORT` (8080), `GET /health` (cek database), `GET /healthz` (tanpa database), koneksi dari `DATABASE_URL`, log ke stderr, dan halaman ramah `503` saat database mati.

| Fitur | Di mana | Fase |
|-------|---------|------|
| Login, daftar, lupa password, profil (Laravel Breeze, Blade) | `web/routes/auth.php`, `web/resources/views/auth/` | Fondasi |
| Buku tamu: `/` (daftar + formulir), `POST /tamu`, `/tamu` (publik), `/api/tamu` (JSON) | `web/app/Http/Controllers/BukuTamuController.php` | Fondasi |
| Identitas kelompok di halaman | env `APP_PEMILIK` (`Kelompok 10 - Portal Berita Kampus`) | Fase 0 |
| `/health` (DB, batas 3 s) dan `/healthz` | `web/app/Http/Controllers/SehatController.php` | Fondasi |
| Antrean: job `KirimNotifikasi` dengan kunci unik (idempotensi), service `worker` | `web/app/Jobs/` | Fase 6 |
| Tugas terjadwal `rekap:harian`, service `scheduler` | `web/routes/console.php` | Fase 6 |
| Unggah gambar/PDF ke disk `s3` (Floci di lab, Supabase Storage/S3 di produksi), tautan bertanda tangan 5 menit | `web/app/Http/Controllers/BerkasController.php` | Fase 2 & 6 |
| Halaman ramah `503` + `Retry-After: 60` saat DB mati | `web/bootstrap/app.php` | Fase 7 |
| Modul Kasus 10 — Portal Berita Kampus (`/berita`, `/berita/{slug}`, `/berita/{id}/foto`, `/berita/kelola`, `/api/berita`) | `web/routes/kasus.php`, `web/app/*/Kasus/`, `web/resources/views/kasus/` | Kasus 10 |

### Rute Kasus 10 — Portal Berita Kampus

Didefinisikan di [web/routes/kasus.php](web/routes/kasus.php):

| Metode & Path | Middleware | Fungsi | Cache / Akses |
| :--- | :--- | :--- | :--- |
| `GET /berita` | `publik` | Daftar artikel berita berstatus `terbit` (filter `?kategori=`) | Publik, boleh di-cache Nginx `60 detik` |
| `GET /berita/{slug}` | `publik` | Detail artikel berita berdasarkan `slug` | Publik, boleh di-cache Nginx `60 detik` |
| `GET /berita/{id}/foto` | `publik` | Stream foto berita dari disk `s3` (privat, tanpa buka bucket publik) | Publik, hanya berita `terbit` |
| `GET /berita/status-sesi` | `web` | Cek status sesi ringan untuk menyelaraskan navbar pada halaman publik ber-cache | Tidak di-cache |
| `GET /berita/kelola` | `web`, `auth` | Halaman redaksi pengelolaan artikel berita | Wajib login (sesi + CSRF) |
| `POST /berita` | `web`, `auth` | Simpan artikel baru (+ unggah foto ke S3) | Wajib login (sesi + CSRF) |
| `GET /berita/{id}/edit` | `web`, `auth` | Form edit artikel berita | Wajib login (sesi + CSRF) |
| `PUT /berita/{id}` | `web`, `auth` | Perbarui artikel berita | Wajib login (sesi + CSRF) |
| `DELETE /berita/{id}` | `web`, `auth` | Hapus artikel berita | Wajib login (sesi + CSRF) |
| `GET /api/berita` | `api` | Daftar artikel berita (JSON API untuk `curl`, `k6`, & uji fungsional) | Publik, JSON |
| `GET /api/berita/{id}` | `api` | Detail artikel berita berdasarkan `id` (JSON API) | Publik, JSON |

## Peta Folder

```text
tb-kel10/
├── README.md  docker-compose.yml                   # compose di akar
├── .gitignore  trivy-secret.yaml  .trivyignore.yaml
├── .github/        workflows/ci.yml  dependabot.yml
├── web/            aplikasi Laravel (konteks build Docker)
│   ├── Dockerfile  Dockerfile.otel  .dockerignore  docker/
│   ├── app/  bootstrap/  config/  database/  lang/  public/  resources/  routes/  tests/
│   └── KASUS.md                                    # panduan modul kasus
├── deploy/
│   ├── compose/    otel.yml  lb.yml  nginx.conf  workers.yml  apache-proses.conf
│   └── k8s/        00-rahasia.yaml … 50-hpa.yaml    # kind + HPA (namespace nim-25161562074)
├── infra/          Terraform per komponen: storage-file/  antrean/
├── observability/  alert + dasbor SLO Grafana sebagai kode
├── tests/          fungsional.sh  pantau.sh  k6/
└── docs/           dokumen desain, uji, keamanan, optimasi, runbook, postmortem & ADR
```

---

## Cara Menjalankan

### Di GitHub Codespaces (Jalur Utama)
1. Buka repo `tb-kel10` → **Code → Codespaces → Create codespace on main** (mesin **2-core**, 8 GB RAM, 32 GB disk).
2. Saat pertama kali dibuka, atur timezone WIB dan jalankan aplikasi dari akar repo:
   ```bash
   echo 'export TZ=Asia/Jakarta' >> ~/.bashrc && source ~/.bashrc
   docker compose up -d --build --wait
   bash tests/fungsional.sh
   docker compose run --rm --build uji
   ```
3. Buka tab **PORTS** → port **8080** → klik ikon bola dunia (**Open in Browser**).
4. Jika halaman tampil polos tanpa CSS di URL Codespaces, jalankan ulang dengan URL publik codespace:
   ```bash
   export APP_URL=https://${CODESPACE_NAME}-8080.${GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN} PAKSA_APP_URL=1
   docker compose up -d --wait
   ```

### Perintah yang Sering Dipakai (dari akar repo)
```bash
# Aplikasi lengkap: http://localhost:8080
docker compose up -d --build --wait
curl -fsS localhost:8080/health          # {"status":"ok","db":"ok"}
bash tests/fungsional.sh                 # uji F-01..F-20 (+ tests/kasus.sh bila ada)
bash tests/pantau.sh                     # pantau /health tiap 2 detik

# Uji PHPUnit & Larastan level 5
docker compose run --rm --build uji
docker compose run --rm uji vendor/bin/phpstan analyse --memory-limit=1G

# Load test k6 (hanya ke compose lokal/Codespaces)
docker run --rm -i --network tb-kel10_default -e URL=http://app:8080 \
  grafana/k6:1.8.2 run --vus 25 --duration 1m - < tests/k6/uji.js

# OpenTelemetry + Grafana: Grafana di port 3000
export NIM=NIM_KAMU COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
docker compose up -d --build --wait

# Load balancer + cache Nginx, dua replika app
docker compose down
COMPOSE_FILE=docker-compose.yml:deploy/compose/lb.yml \
  docker compose up -d --build --wait --scale app=2

# Antrean SQS di Floci
QUEUE_CONNECTION=sqs docker compose up -d --wait

# Kubernetes lokal (kind)
docker build -t tb-web:1.0 web && kind load docker-image tb-web:1.0 --name cc-lab
kubectl apply -f deploy/k8s/
KEY=$(docker run --rm --entrypoint php tb-web:1.0 artisan key:generate --show)
kubectl -n nim-25161562074 create secret generic tb-kunci --from-literal=APP_KEY="$KEY"

# Berhenti (tambahkan -v jika ingin menghapus volume DB & kunci lab)
docker compose down
```

---

## CI/CD, Deploy & Keamanan
- **Pipeline CI (`.github/workflows/ci.yml`):** Menjalankan `composer audit`, `npm audit`, Semgrep `p/default`, `trivy config`, `trivy fs --scanners secret`, Larastan level 5, `php artisan test`, build image, `tests/fungsional.sh`, scan image Trivy, push ke GHCR (saat merge ke `main`), dan deploy ke Render (bila `RENDER_ENABLED=true`).
- **Deploy Produksi:** Railway (`https://tb-kel10-production.up.railway.app`, EU West, `JALANKAN_WORKER=1`, `MIGRASI_SAAT_START=1`, Health Check `/health` — lihat [ADR 0004](docs/adr/0004-migrasi-compute-railway.md)), Neon (PostgreSQL 17 pooled `?sslmode=require`), dan Supabase Storage (bucket privat S3-compatible).
- **Keamanan:** Dilarang keras menyimpan `.env`, `APP_KEY` produksi, access key, `*.tfstate`, `terraform.tfvars`, atau `*.dump` di repositori. Password `latihan` dan kunci Floci `test` hanya untuk lab lokal & CI.

## Dokumentasi & Terraform (`docs/` & `infra/`)
- **Desain & Keputusan:** [docs/kebutuhan.md](docs/kebutuhan.md) · [docs/keputusan.md](docs/keputusan.md) · [docs/arsitektur.md](docs/arsitektur.md)
- **ADR (`docs/adr/`):** [0001 — Pilihan Compute](docs/adr/0001-pilihan-compute.md) · [0002 — Database Terkelola](docs/adr/0002-database-terkelola.md) · [0003 — Pilihan Region](docs/adr/0003-pilihan-region.md) · [0004 — Migrasi Compute ke Railway](docs/adr/0004-migrasi-compute-railway.md)
- **Pengujian, Operasional & Keamanan:** [docs/pengujian.md](docs/pengujian.md) · [docs/runbook.md](docs/runbook.md) · [docs/postmortem.md](docs/postmortem.md) · [docs/keamanan.md](docs/keamanan.md)
- **Optimasi, Komponen & Evaluasi:** [docs/optimasi.md](docs/optimasi.md) · [docs/komponen.md](docs/komponen.md) · `docs/biaya.md` *(dalam proses PR tim)* · `docs/evaluasi.md` *(dalam proses PR tim)*
- **IaC (`infra/`):** Lihat [infra/README.md](infra/README.md) (`storage-file/` dan `antrean/`). Tidak ada `*.tfstate`, `*.tfvars`, atau `.terraform/` yang di-commit (`infra/.gitignore`).

## Contoh Output `terraform plan`

Hasil nyata eksekusi `terraform validate` dan `terraform plan` (Terraform `v1.17.0`, provider `hashicorp/aws v6.74.0`, `TF_VAR_nim=25161562070`, `AWS_ACCESS_KEY_ID=test`, `AWS_SECRET_ACCESS_KEY=test`). Dokumentasi lengkap komponen, resource, variabel, output, serta status `trivy config` terdapat di [docs/komponen.md](docs/komponen.md).

```text
=== STORAGE-FILE VALIDATE ===
Success! The configuration is valid.

=== STORAGE-FILE PLAN ===

Terraform used the selected providers to generate the following execution
plan. Resource actions are indicated with the following symbols:
  + create

Terraform will perform the following actions:

  # aws_s3_bucket.file will be created
  + resource "aws_s3_bucket" "file" {
      + acceleration_status         = (known after apply)
      + acl                         = (known after apply)
      + arn                         = (known after apply)
      + bucket                      = "tb-25161562070-berkas"
      + bucket_domain_name          = (known after apply)
      + bucket_namespace            = (known after apply)
      + bucket_prefix               = (known after apply)
      + bucket_region               = (known after apply)
      + bucket_regional_domain_name = (known after apply)
      + force_destroy               = true
      + hosted_zone_id              = (known after apply)
      + id                          = (known after apply)
      + object_lock_enabled         = (known after apply)
      + policy                      = (known after apply)
      + region                      = "ap-southeast-3"
      + request_payer               = (known after apply)
      + tags_all                    = (known after apply)
      + website_domain              = (known after apply)
      + website_endpoint            = (known after apply)
      ...
    }

  # aws_s3_bucket_public_access_block.file will be created
  + resource "aws_s3_bucket_public_access_block" "file" {
      + block_public_acls       = true
      + block_public_policy     = true
      + bucket                  = (known after apply)
      + id                      = (known after apply)
      + ignore_public_acls      = true
      + region                  = "ap-southeast-3"
      + restrict_public_buckets = true
    }

  # aws_s3_bucket_versioning.file will be created
  + resource "aws_s3_bucket_versioning" "file" {
      + bucket = (known after apply)
      + id     = (known after apply)
      + region = "ap-southeast-3"

      + versioning_configuration {
          + mfa_delete = (known after apply)
          + status     = "Enabled"
        }
    }

Plan: 3 to add, 0 to change, 0 to destroy.

Changes to Outputs:
  + bucket = "tb-25161562070-berkas"

=== ANTREAN VALIDATE ===
Success! The configuration is valid.

=== ANTREAN PLAN ===

Terraform used the selected providers to generate the following execution
plan. Resource actions are indicated with the following symbols:
  + create

Terraform will perform the following actions:

  # aws_sqs_queue.dlq will be created
  + resource "aws_sqs_queue" "dlq" {
      + arn                               = (known after apply)
      + content_based_deduplication       = false
      + deduplication_scope               = (known after apply)
      + delay_seconds                     = 0
      + fifo_queue                        = false
      + fifo_throughput_limit             = (known after apply)
      + id                                = (known after apply)
      + kms_data_key_reuse_period_seconds = 0
      + max_message_size                  = 262144
      + message_retention_seconds         = 1209600
      + name                              = "antrean-25161562070-dlq"
      + name_prefix                       = (known after apply)
      + policy                            = (known after apply)
      + receive_wait_time_seconds         = 0
      + redrive_allow_policy              = (known after apply)
      + redrive_policy                    = (known after apply)
      + region                            = "ap-southeast-3"
      + sqs_managed_sse_enabled           = true
      + tags_all                          = (known after apply)
      + url                               = (known after apply)
      + visibility_timeout_seconds        = 30
    }

  # aws_sqs_queue.utama will be created
  + resource "aws_sqs_queue" "utama" {
      + arn                               = (known after apply)
      + content_based_deduplication       = false
      + deduplication_scope               = (known after apply)
      + delay_seconds                     = 0
      + fifo_queue                        = false
      + fifo_throughput_limit             = (known after apply)
      + id                                = (known after apply)
      + kms_data_key_reuse_period_seconds = 0
      + max_message_size                  = 262144
      + message_retention_seconds         = 345600
      + name                              = "antrean-25161562070"
      + name_prefix                       = (known after apply)
      + policy                            = (known after apply)
      + receive_wait_time_seconds         = 0
      + redrive_allow_policy              = (known after apply)
      + redrive_policy                    = (known after apply)
      + region                            = "ap-southeast-3"
      + sqs_managed_sse_enabled           = true
      + tags_all                          = (known after apply)
      + url                               = (known after apply)
      + visibility_timeout_seconds        = 60
    }

Plan: 2 to add, 0 to change, 0 to destroy.

Changes to Outputs:
  + antrean_url = (known after apply)
  + dlq_arn     = (known after apply)
```

> *Catatan: Siklus `apply` → `plan` (No changes) → `destroy` terhadap Floci (`localhost:4566`) dan `trivy config` Docker belum dijalankan ulang pada mesin lokal ini karena Docker Desktop daemon tidak aktif; detail langkah ulang & status keamanan `trivy config` dicatat di [docs/komponen.md](docs/komponen.md).*
