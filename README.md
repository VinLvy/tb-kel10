# tb-kel10 — Tugas Besar Komputasi Awan

**Kelompok 10** · **Kasus 10:** Portal Berita Kampus *(artikel & foto; sesekali satu berita dibaca puluhan ribu orang)* · **Basis Aplikasi:** Laravel 13 (PHP 8.4) + PostgreSQL 17 (`hannyprastya/tb-laravel`)

> **URL Demo Live:** [https://tb-kel10-production.up.railway.app](https://tb-kel10-production.up.railway.app) *(Railway EU West, HTTPS, healthcheck `/health` Passing — lihat [ADR 0004](docs/adr/0004-migrasi-compute-railway.md))*  
> **Dokumentasi Proyek (`docs/`):** [Kebutuhan](docs/kebutuhan.md) · [Keputusan](docs/keputusan.md) · [Arsitektur](docs/arsitektur.md) · [ADR 0001–0004](docs/adr/) · [Pengujian](docs/pengujian.md) · [Runbook](docs/runbook.md) · [Postmortem](docs/postmortem.md) · [Keamanan](docs/keamanan.md) · [Optimasi](docs/optimasi.md)  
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
- **Dokumen Desain & ADR:** [docs/kebutuhan.md](docs/kebutuhan.md) · [docs/keputusan.md](docs/keputusan.md) · [docs/arsitektur.md](docs/arsitektur.md) · [docs/adr/](docs/adr/) (`0001`–`0004`)
- **Pengujian, Observabilitas, Keamanan & Optimasi:** [docs/pengujian.md](docs/pengujian.md) · [docs/runbook.md](docs/runbook.md) · [docs/postmortem.md](docs/postmortem.md) · [docs/keamanan.md](docs/keamanan.md) · [docs/optimasi.md](docs/optimasi.md)
- **IaC (`infra/`):** Lihat [infra/README.md](infra/README.md) (`storage-file/` dan `antrean/`). Contoh output `terraform plan` & dokumen komponen/biaya/evaluasi akan dilengkapi melalui PR akhir UAS tim.
