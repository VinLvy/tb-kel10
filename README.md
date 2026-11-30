# tb-kel10 — Tugas Besar Komputasi Awan

**Kelompok 10** · **Kasus:** Kasus 10 *(judul lengkap menyusul)* · **Basis Aplikasi:** Laravel 13 (PHP 8.4) + PostgreSQL 17 (`hannyprastya/tb-laravel`)

> **URL Demo Live:** *(akan diisi setelah deploy ke Render di P9)*  
> **Panduan Kerja Tim:** Lihat [ROADMAP.md](ROADMAP.md) dan panduan modul kasus di [web/KASUS.md](web/KASUS.md).

---

## Anggota Kelompok 10

| No | Nama Lengkap | NIM | Username GitHub | Fokus Utama |
|----|--------------|-----|-----------------|-------------|
| 1 | Davin Putra Fibrian | 25161562074 | `@VinLvy` | Setup repo & starter Laravel, pemilik repo |
| 2 | *(menyusul)* | - | `@...` | - |
| 3 | *(menyusul)* | - | `@...` | - |
| 4 | *(menyusul)* | - | `@...` | - |
| 5 | *(menyusul)* | - | `@...` | - |

---

## Isi Starter & Kontrak Aplikasi

Starter ini menjaga kontrak aplikasi untuk alat praktikum P8–P15: HTTP di port `$PORT` (8080), `GET /health` (cek database), `GET /healthz` (tanpa database), koneksi dari `DATABASE_URL`, log ke stderr, dan halaman ramah `503` saat database mati.

| Fitur | Di mana | Pertemuan |
|-------|---------|-----------|
| Login, daftar, lupa password, profil (Laravel Breeze, Blade) | `web/routes/auth.php`, `web/resources/views/auth/` | – |
| Buku tamu: `/` (daftar + formulir), `POST /tamu`, `/tamu` (publik), `/api/tamu` (JSON) | `web/app/Http/Controllers/BukuTamuController.php` | P10 |
| Identitas kelompok di halaman | env `APP_PEMILIK` (`Kelompok 10 - Kasus 10`) | – |
| `/health` (DB, batas 3 s) dan `/healthz` | `web/app/Http/Controllers/SehatController.php` | P8, P10 |
| Antrean: job `KirimNotifikasi` dengan kunci unik (idempotensi), service `worker` | `web/app/Jobs/` | P14 |
| Tugas terjadwal `rekap:harian`, service `scheduler` | `web/routes/console.php` | P14 |
| Unggah gambar/PDF ke disk `s3` (Floci di lab, Supabase Storage/S3 di produksi), tautan bertanda tangan 5 menit | `web/app/Http/Controllers/BerkasController.php` | P4, P14 |
| Halaman ramah `503` + `Retry-After: 60` saat DB mati | `web/bootstrap/app.php` | P15 |
| Slot modul kasus kelompok | `web/routes/kasus.php`, `web/app/*/Kasus/`, `web/resources/views/kasus/` | P9–P15 |

## Peta Folder

```text
tb-kel10/
├── README.md  ROADMAP.md  docker-compose.yml       # compose di akar
├── .gitignore  trivy-secret.yaml  .trivyignore.yaml
├── .github/        workflows/ci.yml  dependabot.yml
├── web/            aplikasi Laravel (konteks build Docker)
│   ├── Dockerfile  Dockerfile.otel  .dockerignore  docker/
│   ├── app/  bootstrap/  config/  database/  lang/  public/  resources/  routes/  tests/
│   └── KASUS.md                                    # panduan modul kasus
├── deploy/
│   ├── compose/    otel.yml  lb.yml  nginx.conf  workers.yml  apache-proses.conf
│   └── k8s/        00-rahasia.yaml … 50-hpa.yaml    # kind + HPA (namespace nim-25161562074)
├── infra/          Terraform per komponen (P14): storage-file/  antrean/
├── observability/  alert + dasbor SLO Grafana sebagai kode (P11)
├── tests/          fungsional.sh  pantau.sh  k6/
└── docs/           dokumen kelompok (dibuat mulai P8)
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

# OpenTelemetry + Grafana (P11): Grafana di port 3000
export NIM=NIM_KAMU COMPOSE_FILE=docker-compose.yml:deploy/compose/otel.yml
docker compose up -d --build --wait

# Load balancer + cache Nginx (P13), dua replika app
docker compose down
COMPOSE_FILE=docker-compose.yml:deploy/compose/lb.yml \
  docker compose up -d --build --wait --scale app=2

# Antrean SQS di Floci (P14)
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
- **Deploy Produksi:** Render (Web Service, `JALANKAN_WORKER=1`, `MIGRASI_SAAT_START=1`, Health Check `/health`), Neon (PostgreSQL 17 pooled `?sslmode=require`), dan Supabase Storage (bucket privat S3-compatible).
- **Keamanan:** Dilarang keras menyimpan `.env`, `APP_KEY` produksi, access key, `*.tfstate`, `terraform.tfvars`, atau `*.dump` di repositori. Password `latihan` dan kunci Floci `test` hanya untuk lab lokal & CI.

## Dokumentasi & Terraform (`docs/` & `infra/`)
- Dokumen perancangan (`kebutuhan.md`, `keputusan.md`, `arsitektur.md`, `adr/`, `pengujian.md`, `runbook.md`, `postmortem*.md`, `keamanan.md`, `optimasi.md`, `biaya.md`, `komponen.md`, `jaringan.md`, `evaluasi.md`) akan dilengkapi mulai Pertemuan 8.
- Contoh output `terraform plan` untuk 5 komponen di [infra/](infra/README.md) akan ditambahkan pada Pertemuan 14.
