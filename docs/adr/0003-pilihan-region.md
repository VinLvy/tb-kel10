# 0003 · Memilih Provider PaaS & Managed Services pada Region Singapore (`ap-southeast-1`) untuk PTS Lingkup Privat

**Status:** Diusulkan · **Tanggal:** 2026-12-06  
**Penyusun:** Jessica Mutiara Indah Sari Kasea (`25161562005` · Anggota 4)  
**Rujukan:** [docs/kebutuhan.md](../kebutuhan.md) · [docs/keputusan.md](../keputusan.md)

## Konteks

Portal Berita Kampus (Kasus 10) melayani pembaca kampus di Indonesia (`1.000` pengguna/hari normal hingga `10.000` pengguna/hari saat berita viral, dengan puncak `20–100 RPS`; pertumbuhan data `~50–180 MB/tahun` DB + `~1,04–3,13 GB/tahun` foto S3, atau disk baku + backup `2×` `~12,2–120,2 GB`; bandwidth HTML `~3,6–35,8 GB/bln`) dan dikelola oleh **5 mahasiswa**. Penempatan server harus memenuhi kerangka hukum Indonesia (**C.1** di [docs/keputusan.md](../keputusan.md#L11-L29)) dengan asumsi status organisasi **Perguruan Tinggi Swasta (PTS / Badan Hukum Privat)**:
1. **PP No. 71/2019 Pasal 21:** Sebagai **PSE Lingkup Privat**, PTS **dapat** mengelola, memproses, dan menyimpan sistem serta data elektronik di wilayah Indonesia **maupun di luar wilayah Indonesia** (berbeda dengan PSE Lingkup Publik/PTN pada Pasal 20), dengan syarat tetap menjamin efektivitas pengawasan Kementerian/Lembaga dan akses penegakan hukum.
2. **UU PDP (UU No. 27/2022) + PP No. 33/2026** *(berlaku efektif penuh 16 Januari 2027)*: Pemrosesan data pribadi umum penulis (`users`) di luar negeri mensyaratkan kepastian lokasi region, DPA vendor, keamanan enkripsi *in-transit* (`HTTPS`, `?sslmode=require`, bucket S3 privat + *signed URL*), serta kesiapan notifikasi insiden maks. **`3×24 jam`**.
3. **Pendaftaran PSE Lingkup Privat** *(PP 71/2019 Pasal 6 & Permenkominfo 5/2020 jo. 10/2021)*: Portal yang menyajikan informasi publik luas wajib terdaftar sebagai **PSE Lingkup Privat** di portal OSS/Kemkomdigi sebelum operasional resmi, dengan inventarisasi jelas atas provider, kode region, dan domain HTTPS.

## Keputusan

Tim menempatkan seluruh komponen utama **Alternatif 1 (skor `4,40`)** pada region **Singapore** (terdekat dari Indonesia di antara region resmi yang didukung vendor terpilih):
- **Compute Web & Worker:** **Render** — region **`singapore`** *(Singapore)*
- **Database PostgreSQL 17:** **Neon** — region **`aws-ap-southeast-1`** *(AWS Asia Pacific Singapore)*
- **Object Storage Foto (S3):** **Supabase Storage** — region **`ap-southeast-1`** *(Southeast Asia Singapore)*

Penempatan terkolokasi di Singapore menjaga latensi antar-komponen (`app` ↔ `DB` ↔ `S3`) tetap rendah, mempertahankan latensi pengguna Indonesia tetap responsif, dan sah secara hukum berdasarkan **PP 71/2019 Pasal 21**.

## Alternatif yang Ditolak

| Alternatif | Skor Matriks (C.4) | Alasan Ditolak |
|---|---:|---|
| **Region Jakarta (`gcp asia-southeast2` / `aws ap-southeast-3`)** pada paket Serverless (`Alt 3`), IaaS (`Alt 2`), atau Managed K8s (`Alt 4`) | **3,75** (Alt 3) · **3,40** (Alt 2) · **3,25** (Alt 4) | Sama-sama lolos C.1 dan unggul secara residensi data domestik, tetapi ditolak pada fase ini karena Render dan Neon belum menyediakan region Jakarta, sementara Alt 2–4 berbiaya tetap lebih mahal (`~$20–$160/bln` pada 1k user) dan lebih kompleks dikelola tim 5 orang dibanding Alt 1 (`4,40`). |
| **Region Amerika / Eropa** *(mis. `us-east-1` / `eu-central-1`)* | **< Alt 1** *(penalti K5)* | Menambah *round-trip latency* signifikan bagi pembaca di Indonesia saat *viral burst* (`50–100 RPS`) dan menjauhkan kedekatan yurisdiksi pengawasan dibanding kawasan Asia Tenggara. |
| **Provider/region tanpa kejelasan lokasi, DPA, atau audit log** | **`GUGUR` (C.1)** | Melanggar syarat mutlak transfer lintas batas UU PDP + PP 33/2026 serta kewajiban efektivitas pengawasan PP 71/2019 Pasal 21 ayat (2)–(3). |

## Konsekuensi

- **`(+)` Kepatuhan sah untuk PTS & latensi antar-layanan minimal:** Penempatan seragam di Singapore (`singapore` / `ap-southeast-1`) menghindari *cross-region latency* antara web, database, dan S3 serta sah menurut **PP 71/2019 Pasal 21 ayat (1)** dengan protokol TLS penuh dan bucket privat.
- **`(-)` Ketergantungan transfer lintas batas & pemicu tinjau ulang:** Pemrosesan data di Singapore tetap merupakan transfer lintas batas menurut UU PDP + PP 33/2026. Jika setelah Januari 2027 yayasan atau aturan turunan mewajibkan residensi penuh di Indonesia, keputusan ditinjau ulang untuk migrasi ke Jakarta (`asia-southeast2` / `ap-southeast-3`) memakai `Dockerfile`, `pg_dump`/`pg_restore`, dan `aws s3 sync`.
- **`(!)` Perbedaan Lingkungan Latihan Tugas Besar vs Rancangan Produksi Organisasi:**
  - **Lingkungan Latihan (Saat Ini):** Seluruh pengujian di Codespaces/Docker (`Floci`, DB `latihan`) maupun *deploy demo* Render/Neon/Supabase hanya menggunakan **data contoh/sintetis** dari `KasusSeeder.php` (bukan data pribadi mahasiswa/dosen asli), tidak melayani masyarakat luas secara resmi, dan belum didaftarkan ke portal PSE OSS.
  - **Rancangan Produksi Organisasi (PTS Nyata):** Sebelum rilis resmi ke sivitas akademika dan publik, pengelola kampus wajib **mendaftarkan sistem sebagai PSE Lingkup Privat di OSS/Kemkomdigi**, mengikat DPA resmi dengan Render/Neon/Supabase, memakai domain resmi kampus + HTTPS, mengaktifkan audit log terpusat (akses pengawasan sesuai PP 71/2019 Pasal 21 ayat 2–3), serta menetapkan SOP notifikasi insiden kebocoran data maks. **`3×24 jam`** sesuai UU PDP + PP 33/2026.
