# 0001 · Memilih PaaS Kontainer Terkelola (Render) sebagai Compute Utama dengan Model Public Cloud

**Status:** Diusulkan · **Tanggal:** 2026-12-06  
**Penyusun:** Jessica Mutiara Indah Sari Kasea (`25161562005` · Anggota 4)  
**Rujukan:** [docs/kebutuhan.md](../kebutuhan.md) · [docs/keputusan.md](../keputusan.md)

## Konteks

Portal Berita Kampus (Kasus 10, asumsi **PTS / PSE Lingkup Privat**) bersifat sangat *read-heavy* (**95%–98%** operasi baca `GET`) dengan pola beban *viral spike*:
- **Trafik & RPS:** Pada kondisi normal (`1.000` pengguna/hari, `5.000 req/hari`), beban rata-rata `~0,06 RPS` dan puncak `~1,7–5 RPS` (hitungan baku P9: `100` bersamaan, **`20 RPS`**, **`2 vCPU`**, **`2 GB RAM`**). Saat berita viral (`10.000` pengguna/hari, `50.000 req/hari`), `40%` trafik masuk dalam 10 menit menghasilkan **`20 RPS`** rata-rata dengan *micro-burst* **`50–100 RPS`** — rasio puncak ÷ biasa **`35×` sampai `>100×`** (hitungan baku P9: `1.000` bersamaan, **`200 RPS`**, **`4 × 4 vCPU`**, **`4 × 2 GB RAM`** / `2–6` replika + cache `publik`).
- **Baseline, Data & Tim:** Stack starter (`app` idle `54,61 MiB`, total 5 container `201,89 MiB`, `WORKERS=4`) melayani pertumbuhan DB `~50–180 MB/tahun` + foto S3 `~1,04–3,13 GB/tahun` (disk baku + backup `2×`: `~12,2–120,2 GB`) dengan tim kecil **5 mahasiswa**.
- **Regulasi:** Sebagai PTS Lingkup Privat, sistem wajib mematuhi **UU PDP (UU 27/2022) + PP 33/2026**, **PP 71/2019 Pasal 21**, dan kewajiban daftar **PSE Lingkup Privat** (HTTPS kustom, enkripsi transit, audit log).

## Keputusan

Tim memilih **Alternatif 1 — PaaS Kontainer Terkelola (Render Web Service, `JALANKAN_WORKER=1`, region `singapore`)** yang dipadukan dengan Neon PostgreSQL 17 dan Supabase Storage S3 menggunakan model deployment **`Public Cloud`**. Aplikasi dikemas melalui `Dockerfile` standar OCI dengan pemisahan rute `publik` (`Cache-Control: public, max-age=60`) dan healthcheck `/health` untuk menyerap lonjakan pembaca sekaligus menjaga efisiensi biaya (`$0` di tier free lab/uji, `~$55–$70/bln` produksi 1k user, `~$260–$460/bln` pada 10k user).

## Alternatif yang Ditolak

Seluruh skor diturunkan langsung dari matriks C.4 (`K1=30, K2=25, K3=15, K4=15, K5=10, K6=5`, skala `1–5`):

| Alternatif | Skor Matriks | Alasan Ditolak |
|---|---:|---|
| **Alt 3: Serverless Container** *(Cloud Run / AWS ECS Fargate + Cloud SQL/RDS)* | **3,75** | Runner-up (`-0,65` di bawah Alt 1). Komputasi HTTP hemat saat sepi, tetapi biaya *managed DB* 24/7 (`~$15–$130/bln`), *cold start*, serta konfigurasi IAM, VPC connector, dan layanan worker terpisah menambah beban tim 5 orang. |
| **Alt 2: IaaS / Cloud VM** *(AWS EC2 / GCP GCE + Docker Compose + Nginx)* | **3,40** | VM tunggal bersifat statis sehingga butuh konfigurasi manual LB, *auto-scaling*, patching OS, SSL, dan backup; pada 10k user memerlukan `4` VM besar (`~$390–$635/bln`) yang boros saat trafik normal `~0,06 RPS`. |
| **Alt 4: Managed Kubernetes** *(GKE / AWS EKS + HPA)* | **3,25** | Biaya tetap *control plane* (`$73/bln` di EKS) + node + LB terlalu mahal (`~$90–$160/bln` untuk 1k user, `~$450–$650/bln` untuk 10k user) dan kompleksitas kluster terlalu tinggi bagi tim 5 mahasiswa. |
| **Shared/Free Hosting tanpa TLS DB & tanpa kejelasan DPA/Region** | **`GUGUR` (C.1)** | Tidak memenuhi syarat mutlak UU PDP + PP 33/2026 & PP 71/2019 (tanpa `?sslmode=require`, tanpa bucket privat S3, dan lokasi/audit akses tidak transparan). |

## Konsekuensi

- **`(+)` Stabil terhadap uji kepekaan (`C.5`):** Menggeser bobot kriteria tertinggi `K1` sebesar **`+10`** (`40, 20, 10, 15, 10, 5`) dan **`-10`** (`20, 30, 20, 15, 10, 5`) menghasilkan skor Alt 1 **`4,45`** dan **`4,35`** — tetap unggul konstan **`+0,65`** atas Alt 3 (`3,80` dan `3,70`).
- **`(+)` Operasional cepat & hemat:** Deploy otomatis dari `.github/workflows/ci.yml`, HTTPS otomatis, dan biaya `$0` saat pengembangan/uji.
- **`(-)` Risiko hasil uji kepekaan ekstrem:** Alt 1 hanya kalah `1` poin dari Alt 3 pada **K6 (Portabilitas: `3` vs `4`)**. Pemenang baru bergeser ke Alt 3 jika bobot digeser ekstrem **`+33` poin ke K6** (`K6: 5 → 38`, `K1 → 0`, `K2 → 22`), menghasilkan `Alt 3 = 3,78` vs `Alt 1 = 3,77`.
- **`(-)` Risiko *vendor lock-in* & *exit plan*:** Ketergantungan pada deploy hook Render dan worker dalam satu web service dimitigasi karena aplikasi tetap memakai `Dockerfile` OCI standar dan manifest cadangan `deploy/k8s/` + `docker-compose.yml`, sehingga dapat dipindahkan ke **DigitalOcean (`SGP1`)**, **GCP Cloud Run/GKE (`asia-southeast2`)**, atau **AWS (`ap-southeast-3`)** tanpa ubah kode. Keputusan ditinjau ulang tiap **6 bulan**, atau bila trafik rutin `> 5.000` user/hari, *burst* berulang `> 100 RPS`, atau tagihan melampaui `$150–$200/bln`.
