# Keputusan Cloud & Analisis Regulasi — Portal Berita Kampus (Kasus 10)

> **Kelompok:** 10 (`tb-kel10`)  
> **Kasus 10:** Portal Berita Kampus *(artikel dan foto; sesekali satu berita dibaca puluhan ribu orang)*  
> **Status Organisasi (Asumsi Tim):** Perguruan Tinggi Swasta (PTS / Swasta — **PSE Lingkup Privat**)  
> **Penyusun:** Irene Patrisia Putri A.P (`25161562040` · Anggota 2) · *Branch `a2/keputusan`*  
> **Dokumen Terkait:** [docs/kebutuhan.md](kebutuhan.md) · [docs/arsitektur.md](arsitektur.md) · [docs/adr/](adr/)

---

## C.1 Cek Regulasi (Syarat Mutlak Sebelum Penilaian)

Portal Berita Kampus pada perguruan tinggi berstatus **PTS (Swasta)** dikategorikan sebagai layanan milik badan hukum/yayasan swasta (**PSE Lingkup Privat**). Data yang dikelola terdiri atas artikel berita dan foto publik (tanpa login untuk pembaca) serta data pribadi umum milik penulis/redaksi pada tabel `users` (nama, email, hash kata sandi) dan metadata unggahan `berkas` ([docs/kebutuhan.md](kebutuhan.md#L20-L87)).

| Regulasi | Ketentuan Utama untuk Kasus 10 (PTS / Lingkup Privat) | Perlakuan & Kontrol Teknis Wajib | Status Kepatuhan & Kriteria `GUGUR` |
|---|---|---|---|
| **UU PDP (UU No. 27/2022) + PP No. 33/2026** *(diundangkan 16 Juli 2026, berlaku efektif penuh 16 Januari 2027)* | Mengatur dasar pemrosesan data pribadi umum (`users`), prinsip minimasi data, keamanan pemrosesan, **kewajiban notifikasi kegagalan pelindungan data maks. 3×24 jam**, serta ketentuan **transfer data pribadi lintas batas negara**. *(Lingkungan praktikum hanya memakai data contoh/seeder, bukan data pribadi sivitas akademika asli).* | 1. Pembaca publik mengakses grup rute `publik` & `api` tanpa akun/pelacakan.<br>2. Wajib enkripsi *in-transit* (`HTTPS` untuk web, `?sslmode=require` untuk PostgreSQL) dan bucket S3 privat dengan *signed URL* sementara.<br>3. Penempatan di region luar negeri (mis. Singapore) wajib memiliki perjanjian pemrosesan data (DPA) & standar keamanan setara dari penyedia cloud. | **Syarat Mutlak.** Alternatif yang tidak mendukung TLS/SSL database, tidak memiliki kontrol akses bucket privat, atau tidak menyediakan kejelasan region/DPA ditandai **`GUGUR`**. |
| **PP No. 71/2019 Pasal 21** *(Pengelolaan Sistem & Data Elektronik PSE Lingkup Privat)* | **Pasal 21 ayat (1):** PSE Lingkup Privat **dapat** melakukan pengelolaan, pemrosesan, dan penyimpanan sistem & data elektronik **di wilayah Indonesia maupun di luar wilayah Indonesia** (berbeda dengan PSE Lingkup Publik/PTN pada Pasal 20).<br>**Pasal 21 ayat (2)–(3):** Jika ditempatkan di luar Indonesia, wajib menjamin efektivitas pengawasan Kementerian/Lembaga & memberikan akses untuk penegakan hukum. | Penempatan di region **Jakarta (Indonesia)** maupun **Singapore** sama-sama sah untuk PTS, dengan syarat tetap menyediakan log akses terpusat, audit trail, dan kendali akses administratif yang dapat diaudit bila diminta instansi pengawas. | **Lolos untuk Jakarta & Singapore.** Penyedia yang tidak menyediakan audit log akses atau menolak mekanisme kepatuhan pengawasan RI ditandai **`GUGUR`**. |
| **Pendaftaran PSE Lingkup Privat** *(PP 71/2019 Pasal 6 & Permenkominfo No. 5/2020 jo. 10/2021)* | Penyelenggara sistem yang menyajikan informasi elektronik (artikel & foto) kepada masyarakat luas wajib mendaftar sebagai **PSE Lingkup Privat** melalui portal **OSS / Kemkomdigi** sebelum rilis produksi resmi (pelanggaran berisiko teguran hingga pemutusan akses). | Alternatif cloud wajib mendukung **domain resmi kampus + HTTPS**, publikasi identitas pengelola/kontak redaksi, serta inventarisasi detail komponen (provider, kode region, jenis data, sistem keamanan) untuk formulir pendaftaran PSE. | **Syarat Mutlak.** Layanan yang tidak mendukung domain/HTTPS kustom atau menyembunyikan lokasi pemrosesan data ditandai **`GUGUR`**. |

### Penyaringan Awal Alternatif (Status Lolos vs `GUGUR`)

| Kandidat Alternatif | Status Cek C.1 | Keterangan |
|---|---|---|
| **Contoh Ditolak:** *Shared/Free Hosting Tanpa Enkripsi DB & Tanpa kejelasan DPA/Region* | **`GUGUR`** | Tidak memenuhi keamanan transit PostgreSQL (`sslmode=require`), tidak memiliki bucket S3 privat, dan tidak transparan atas lokasi/audit akses sehingga **tidak dihitung di matriks C.4**. |
| **Alternatif 1:** PaaS Kontainer + Managed DB Serverless + Object Storage S3 | **LOLOS** | Mendukung HTTPS otomatis, TLS DB (`?sslmode=require`), bucket privat S3, DPA vendor jelas, serta region Singapore yang sah berdasarkan PP 71/2019 Pasal 21. |
| **Alternatif 2:** IaaS / Cloud VM + Docker Compose + Nginx Cache | **LOLOS** | Mendukung region Jakarta maupun Singapore, enkripsi penuh, kontrol firewall/VM penuh, dan logging sistem yang dapat diaudit. |
| **Alternatif 3:** Serverless Container + Managed PostgreSQL + Object Storage | **LOLOS** | Mendukung region Jakarta maupun Singapore, IAM terpusat, audit log otomatis, dan enkripsi *in-transit* serta *at-rest*. |
| **Alternatif 4:** Managed Kubernetes (Cluster + HPA) + Managed DB + Object Storage | **LOLOS** | Mendukung region Jakarta maupun Singapore, TLS end-to-end, RBAC/audit log kluster, dan pemisahan secret Kubernetes. |

---

## C.2 Alternatif Realistis, Padanan 2 Provider & Estimasi Biaya Bulanan

Acuan ukuran kapasitas diambil langsung dari [docs/kebutuhan.md Bag. 3](kebutuhan.md#L104-L162):
- **Skenario 1.000 pengguna/hari (Normal):** Compute `2 vCPU`, `2 GB RAM` (1 mesin); Disk 1 tahun `+ backup 2×` = `~12,2 GB` (`~13 GB`, pertumbuhan operasional DB `~50–70 MB/thn` & foto S3 `~1,04 GB/thn`); Bandwidth HTML `4 Mbps` (`~3,6 GB/bln`), foto S3 `~1,43 GB/hari` sebelum cache.
- **Skenario 10.000 pengguna/hari (Viral Burst 50–100 RPS):** Compute `4 × 4 vCPU` (`16 vCPU` total), `4 × 2 GB RAM` (`8 GB` total) *(atau `2–6` replika + cache reverse proxy Nginx pada rute `publik`)*; Disk 1 tahun `+ backup 2×` = `~120,2 GB` (`~121 GB`, pertumbuhan operasional DB `~140–180 MB/thn` & foto S3 `~3,13 GB/thn`); Bandwidth HTML `40 Mbps` (`~35,8 GB/bln`), foto S3 `~14,3 GB/hari` sebelum cache.

> **Catatan Sumber Biaya:** Perkiraan biaya di bawah dihitung menggunakan daftar harga & kalkulator resmi publik masing-masing provider tanpa login (tarif USD per Desember 2026).

| Alternatif | Jenis Layanan | Padanan Provider A (Utama) | Padanan Provider B (Pembanding) | Estimasi Biaya 1.000 Pengguna/bln | Estimasi Biaya 10.000 Pengguna/bln |
|---|---|---|---|---|---|
| **Alt 1** | **PaaS Kontainer + Managed DB Serverless + Object Storage S3** | **Render** (`Web Service`, region `singapore`) + **Neon** (`PostgreSQL 17`, `aws-ap-southeast-1`) + **Supabase Storage** (`S3`, `ap-southeast-1`) | **DigitalOcean** (`App Platform` + `Managed PostgreSQL` + `DO Spaces S3`, region `SGP1` Singapore) | **A:** `$0` *(tier Free lab/uji)*; **`~$55–$70`** *(produksi always-on: Render Standard `$25` + Neon Launch `~$5–$19` + Supabase Pro `$25`)*<br>**B:** **`~$32–$64`** *(App `$12–$29` + DB `$15–$30` + Spaces `$5`)* | **A:** **`~$260–$460`** *(Render Pro/autoscale `2–4` instance + Workspace Pro `$25` + Neon Launch `$39–$78` + Supabase Pro `$25` + egress)*<br>**B:** **`~$150–$295`** *(App dedicated multi-instance + DB `$30–$60` + Spaces `$5`)* |
| **Alt 2** | **IaaS / Cloud VM + Docker Compose + Nginx Cache** | **AWS** (`EC2` + `EBS` + `RDS PostgreSQL` + `S3`, region `ap-southeast-1` Singapore / `ap-southeast-3` Jakarta) | **Google Cloud** (`Compute Engine` + `Persistent Disk` + `Cloud SQL` + `GCS`, region `asia-southeast2` Jakarta) | **A:** **`~$22–$40`** *(EC2 `t3.small` `$19,27` + EBS `$2` + S3/egress; atau +RDS `db.t4g.micro` `$15`)*<br>**B:** **`~$37–$41`** *(VM `e2-medium` `$32,89` + disk + GCS; `~$90–$105` jika +Cloud SQL terpisah)* | **A:** **`~$390–$460`** *(4 × `t3.xlarge` `~$310–$330` + ALB `$20` + EBS `$12` + RDS + S3/egress)*<br>**B:** **`~$480–$635`** *(4 × `e2-standard-4` + Cloud LB + Cloud SQL + GCS)* |
| **Alt 3** | **Serverless Container + Managed PostgreSQL + Object Storage** | **Google Cloud** (`Cloud Run` + `Cloud SQL PostgreSQL 17` + `Cloud Storage`, region `asia-southeast2` Jakarta) | **AWS** (`ECS Fargate / App Runner` + `Amazon RDS PostgreSQL 17` + `Amazon S3`, region `ap-southeast-1` / `ap-southeast-3`) | **A:** **`~$20–$70`** *(Cloud Run `$0–$5` berkat kuota gratis + Cloud SQL single-zone `$15–$60` + GCS)*<br>**B:** **`~$40–$65`** *(Fargate + RDS `db.t4g.micro` + S3)* | **A:** **`~$120–$270`** *(Cloud Run auto-scale + min-instance + Cloud SQL `$65–$130` + GCS egress)*<br>**B:** **`~$160–$320`** *(Fargate `2–6` task + ALB + RDS + S3)* |
| **Alt 4** | **Managed Kubernetes (Cluster + HPA) + Managed DB + Object Storage** | **Google Cloud** (`GKE` + `Cloud SQL` + `Cloud Storage`, region `asia-southeast2` / `asia-southeast1`) | **AWS** (`EKS` + `Amazon RDS PostgreSQL` + `Amazon S3`, region `ap-southeast-1` Singapore) | **A:** **`~$90–$160`** *(node `e2-medium` + Cloud SQL + GCS)*<br>**B:** **`~$130–$150`** *(EKS control plane fixed `$73` + node + RDS + S3)* | **A:** **`~$450–$650`** *(node pool `4 × 4 vCPU` + HPA + LB + Cloud SQL + GCS)*<br>**B:** **`~$480–$620`** *(EKS `$73` + 4 node + ALB + RDS + S3)* |

---

## C.3 Kriteria dan Pembagian Bobot

| Kode | Kriteria Evaluasi | Bobot | Keterangan |
|---|---|---:|---|
| **K1** | Ketahanan Lonjakan Trafik & Auto-Scaling | **30** | Kemampuan menyerap *viral burst* 35×–>100× (`50–100 RPS`) tanpa error `502`/`503` dan tanpa kehabisan koneksi DB. |
| **K2** | Efisiensi Biaya Bulanan (1k–10k Pengguna) | **25** | Kewajaran biaya operasional untuk anggaran PTS baik saat trafik harian sepi (`~0,06 RPS`) maupun saat skala naik. |
| **K3** | Kemudahan Deploy, CI/CD & Operasional | **15** | Kemudahan integrasi GitHub Actions, pemeliharaan oleh tim kecil 5 mahasiswa, dan dukungan healthcheck/worker. |
| **K4** | Ketersediaan, Managed DB & Backup | **15** | Dukungan PostgreSQL 17 terkelola, *connection pooling*, backup otomatis, dan kemudahan pemulihan (RPO/RTO). |
| **K5** | Kepatuhan Regulasi, Keamanan & Latensi | **10** | Kesiapan pemenuhan UU PDP + PP 33/2026 & PP 71/2019 (TLS, bucket privat, audit log, serta latensi rendah dari Indonesia). |
| **K6** | Portabilitas & Minim Vendor Lock-In | **5** | Kemudahan memindahkan container Docker, PostgreSQL, dan bucket S3 ke penyedia lain jika dibutuhkan di masa depan. |
| | **Total Bobot** | **100** | |

**Alasan Bobot Tertinggi (`30` — Ketahanan Lonjakan Trafik & Auto-Scaling):**  
Kriteria ini paling menentukan karena tantangan utama Portal Berita Kampus adalah pola beban *read-heavy* dengan lonjakan viral mendadak hingga 35×–>100× (`50–100 RPS`), sehingga kegagalan menyerap *burst* akan langsung menjatuhkan layanan saat berita terpenting kampus diakses serentak.

---

## C.4 Matriks Keputusan & Alasan Skor

Perhitungan dilakukan di Google Sheets menggunakan rumus `=SUM(B2:B7)` (total bobot `100`) dan `=SUMPRODUCT($B$2:$B$7; C2:C7)/100` (skala skor `1–5`: `1` = sangat kurang, `2` = kurang, `3` = cukup, `4` = baik, `5` = sangat baik).

| Kriteria | Bobot | Alt 1: PaaS *(Render+Neon+Supabase / DO)* | Alt 2: IaaS VM *(AWS EC2 / GCP GCE)* | Alt 3: Serverless *(Cloud Run / Fargate)* | Alt 4: Managed K8s *(GKE / AWS EKS)* |
|---|---:|---:|---:|---:|---:|
| **Ketahanan Lonjakan Trafik & Auto-Scaling** | 30 | **5** | **3** | **4** | **4** |
| **Efisiensi Biaya Bulanan (1k–10k Pengguna)** | 25 | **4** | **4** | **3** | **2** |
| **Kemudahan Deploy, CI/CD & Operasional** | 15 | **5** | **3** | **4** | **2** |
| **Ketersediaan, Managed DB & Backup** | 15 | **4** | **3** | **4** | **4** |
| **Kepatuhan Regulasi, Keamanan & Latensi** | 10 | **4** | **4** | **4** | **4** |
| **Portabilitas & Minim Vendor Lock-In** | 5 | **3** | **4** | **4** | **5** |
| **Total Skor Akhir** | **100** | **4,40** | **3,40** | **3,75** | **3,25** |

**Peringkat:** **1. Alt 1 (`4,40`)** · **2. Alt 3 (`3,75`)** · **3. Alt 2 (`3,40`)** · **4. Alt 4 (`3,25`)**

### Alasan Skor per Sel (1 Kalimat per Sel)

1. **Ketahanan Lonjakan Trafik & Auto-Scaling (Bobot 30):**
   - **Alt 1 (`5`):** PaaS mendukung penskalaan horizontal instan/autoscaling dan dipadukan dengan Neon *connection pooler* serta CDN/caching sehingga sangat siap menahan lonjakan viral `50–100 RPS` tanpa kelelahan koneksi DB.
   - **Alt 2 (`3`):** VM tunggal IaaS bersifat statis sehingga membutuhkan konfigurasi *Load Balancer* dan *Auto Scaling Group* manual agar tidak kewalahan saat lonjakan mendadak.
   - **Alt 3 (`4`):** Kontainer serverless melakukan *scale-out* HTTP sangat cepat saat burst, namun tetap memerlukan jeda *cold start* kecil serta penanganan terpisah untuk worker antrean latar.
   - **Alt 4 (`4`):** Managed Kubernetes dengan HPA (`deploy/k8s/50-hpa.yaml`) andal menskalakan pod `2–6` replika saat beban CPU naik, walau butuh waktu *provisioning* node baru bila kapasitas node awal penuh.

2. **Efisiensi Biaya Bulanan 1k–10k Pengguna (Bobot 25):**
   - **Alt 1 (`4`):** PaaS modular memiliki tier gratis untuk fase lab/uji dan biaya produksi awal yang sangat efisien serta terprediksi sebelum perlu naik ke paket autoscaling.
   - **Alt 2 (`4`):** Harga VM dasar untuk skenario 1.000 pengguna relatif murah dan flat per bulan, meski menjadi kurang efisien jika harus menyewa 4 VM besar terus-menerus untuk berjaga lonjakan sesaat.
   - **Alt 3 (`3`):** Komputasi HTTP *pay-per-use* hemat saat sepi, tetapi biaya *managed database* (`Cloud SQL`/`RDS`) yang menyala 24/7 serta worker terpisah membuat total biaya awal lebih tinggi dari PaaS serverless.
   - **Alt 4 (`2`):** Adanya biaya tetap *control plane* (seperti `$73/bln` di EKS), beberapa node pekerja, dan *load balancer* membuat biaya minimum bulanan terlalu mahal untuk portal berita kampus skala 1.000 pengguna.

3. **Kemudahan Deploy, CI/CD & Operasional (Bobot 15):**
   - **Alt 1 (`5`):** Deploy otomatis via GitHub Actions/deploy hook, pembaruan TLS otomatis, dan integrasi langsung dengan starter (`JALANKAN_WORKER=1`, `/health`) meminimalkan beban operasional tim mahasiswa.
   - **Alt 2 (`3`):** Pengelolaan VM menuntut konfigurasi manual sistem operasi, Nginx, Docker Compose, sertifikat SSL, serta pembaruan keamanan berkala oleh tim.
   - **Alt 3 (`4`):** Penyedia menangani infrastruktur runtime container dan HTTPS, tetapi tim tetap perlu merangkai konfigurasi IAM, VPC connector, dan layanan worker secara terpisah.
   - **Alt 4 (`2`):** Mengelola kluster Kubernetes produksi membutuhkan keahlian khusus (manifest, Ingress, Secret, HPA, upgrade kluster) yang berisiko tinggi bagi tim kecil 5 orang.

4. **Ketersediaan, Managed DB & Backup (Bobot 15):**
   - **Alt 1 (`4`):** Neon menyediakan PostgreSQL 17 terkelola dengan *point-in-time restore*/branching serta Supabase Storage terkelola, meski ketersediaan multi-region lanjutan membutuhkan paket berbayar lebih tinggi.
   - **Alt 2 (`3`):** Bila database dijalankan di dalam VM yang sama, backup dan failover harus diatur manual, kecuali menambah layanan RDS/Cloud SQL terpisah yang menaikkan kompleksitas dan biaya.
   - **Alt 3 (`4`):** Cloud SQL / Amazon RDS menyediakan backup otomatis harian, patching terkelola, dan opsi High Availability yang matang untuk skenario produksi.
   - **Alt 4 (`4`):** Kombinasi Kubernetes dengan Cloud SQL / Amazon RDS menawarkan ketahanan tinggi (*self-healing* pod + DB terkelola), namun tetap bergantung pada stabilitas konfigurasi kluster.

5. **Kepatuhan Regulasi, Keamanan & Latensi (Bobot 10):**
   - **Alt 1 (`4`):** Mendukung HTTPS, TLS DB (`?sslmode=require`), bucket privat S3, dan region Singapore yang rendah latensi ke Indonesia serta sah untuk PTS (PP 71/2019 Pasal 21), meski belum tersedia region fisik di Jakarta pada Render/Neon.
   - **Alt 2 (`4`):** AWS dan GCP menyediakan opsi region Jakarta (`ap-southeast-3` / `asia-southeast2`) yang optimal untuk UU PDP/PP 33/2026, namun pengerasan keamanan OS/firewall menjadi tanggung jawab pengelola.
   - **Alt 3 (`4`):** Tersedia di region Jakarta maupun Singapore dengan isolasi IAM dan audit log bawaan yang sangat memudahkan pelaporan kepatuhan dan pengawasan.
   - **Alt 4 (`4`):** Mendukung region Jakarta maupun Singapore serta isolasi jaringan/RBAC yang kuat, asalkan kebijakan keamanan kluster dan secret dikonfigurasi dengan benar.

6. **Portabilitas & Minim Vendor Lock-In (Bobot 5):**
   - **Alt 1 (`3`):** Aplikasi tetap dikemas dalam Docker standar, PostgreSQL 17, dan protokol S3, namun konfigurasi deploy hook, fitur *branching* Neon, dan worker dalam satu web service cukup terikat pada konvensi PaaS.
   - **Alt 2 (`4`):** Stack Docker Compose + Nginx di VM Linux sangat mudah dipindahkan ke penyedia VPS/cloud mana pun tanpa mengubah kode aplikasi.
   - **Alt 3 (`4`):** Menggunakan citra kontainer OCI standar dan PostgreSQL/S3 standar, meski definisi layanan serverless (Cloud Run YAML / ECS Task Definition) berbeda antar provider.
   - **Alt 4 (`5`):** Manifest Kubernetes standar (`deploy/k8s/`) memberikan portabilitas lintas penyedia cloud tertinggi karena hampir seluruh vendor besar mendukung API Kubernetes yang seragam.

---

## C.5 Uji Kepekaan (Pergeseran Bobot ±10 Poin)

Bobot kriteria tertinggi **K1 (Ketahanan Lonjakan Trafik & Auto-Scaling = `30`)** digeser `+10` dan `-10` poin dengan menyesuaikan bobot **K2** dan **K3** masing-masing `∓5` poin agar total tetap `100`:

| Skenario Uji | Bobot (`K1, K2, K3, K4, K5, K6`) | Alt 1 | Alt 2 | Alt 3 | Alt 4 | Pemenang & Selisih vs Runner-Up |
|---|---|---:|---:|---:|---:|---|
| **Baseline (C.4)** | `30, 25, 15, 15, 10, 5` | **4,40** | 3,40 | 3,75 | 3,25 | **Alt 1** (unggul `+0,65` atas Alt 3) |
| **Geser `+10` (`K1 → 40`)** | `40, 20, 10, 15, 10, 5` | **4,45** | 3,35 | 3,80 | 3,45 | **Alt 1** (tetap menang, selisih `+0,65` atas Alt 3) |
| **Geser `-10` (`K1 → 20`)** | `20, 30, 20, 15, 10, 5` | **4,35** | 3,45 | 3,70 | 3,05 | **Alt 1** (tetap menang, selisih `+0,65` atas Alt 3) |

**Analisis Titik Balik Pergantian Pemenang (untuk masukan risiko ADR `0001`):**
- Pada pergeseran **`±10` poin** (bahkan hingga pergeseran `±30` poin antar kriteria `K1`, `K2`, dan `K3`), **pemenang tidak pernah berubah (tetap Alt 1)** karena Alt 1 unggul atau seri terhadap runner-up (Alt 3) pada **5 dari 6 kriteria** (`K1`, `K2`, `K3`, `K4`, `K5`) dan hanya kalah `1` poin di **K6 (Portabilitas: `3` vs `4`)**.
- Secara matematis, pemenang baru akan berganti dari **Alt 1 ke Alt 3** hanya jika bobot digeser secara ekstrem ke **K6 (Portabilitas)** sebesar **`+33` poin** (misalnya `K1: 30 → 0`, `K2: 25 → 22`, sehingga `K6: 5 → 38`), yang menghasilkan skor `Alt 3 = 3,78` mengungguli `Alt 1 = 3,77`.
- **Kesimpulan Kepekaan:** Keputusan memilih **Alternatif 1 sangat stabil (*robust*)** dan tidak sensitif terhadap variasi preferensi bobot yang wajar.

---

## C.6 Keputusan Akhir

### 1. Alternatif Terpilih & 3 Alasan Utama
Tim memilih **Alternatif 1 — PaaS Kontainer + Managed DB Serverless + Object Storage S3** (skor tertinggi **`4,40`**) dengan tiga alasan utama:
1. **Kesiapan menghadapi pola *burst* Kasus 10:** Kombinasi container web terkelola, pemisahan rute `publik` (`Cache-Control: public, max-age=60`), dan *connection pooling* PostgreSQL di Neon menjaga stabilitas aplikasi saat lonjakan pembaca berita viral (`50–100 RPS`) tanpa kehabisan koneksi database.
2. **Efisiensi biaya & waktu operasional tim kecil:** Memungkinkan fase pengembangan dan uji coba berjalan dengan biaya `$0` pada tier gratis, serta deploy otomatis langsung dari `.github/workflows/ci.yml` tanpa beban pemeliharaan OS server atau kluster Kubernetes.
3. **Kepatuhan regulasi PTS & keamanan bawaan:** Mendukung HTTPS otomatis, koneksi PostgreSQL terenkripsi (`?sslmode=require`), serta penyimpanan foto pada bucket S3 privat dengan tautan bertanda tangan berdurasi 5 menit sesuai kebutuhan UU PDP + PP 33/2026 dan PP 71/2019 Pasal 21.

### 2. Model Deployment, Provider & Kode Region
- **Model Deployment:** **`Public Cloud`** *(layanan cloud publik terkelola dengan isolasi proyek/akun, enkripsi TLS, dan akses privat bucket untuk operasional portal berita publik milik PTS).*
- **Provider & Kode Region Terpilih (sinkron dengan Diagram C4 `docs/arsitektur.md`):**
  - **Compute Aplikasi Web & Worker (`JALANKAN_WORKER=1`):** **Render** — region **`singapore`** *(Singapore)*
  - **Database Terkelola (PostgreSQL 17):** **Neon** — region **`aws-ap-southeast-1`** *(AWS Asia Pacific (Singapore))*
  - **Object Storage Foto (S3-Compatible):** **Supabase Storage** — region **`ap-southeast-1`** *(Southeast Asia (Singapore))*

### 3. Risiko *Vendor Lock-In* & *Exit Plan*
- **Risiko Utama:** Ketergantungan pada integrasi spesifik platform (deploy hook Render, fitur *branching*/serverless pooler Neon, dan konfigurasi bucket/autentikasi proyek Supabase Storage) yang dapat menyulitkan jika salah satu vendor menaikkan harga drastis atau mengalami gangguan regional berkepanjangan.
- **Mitigasi & *Exit Plan*:** Aplikasi dikemas dalam `Dockerfile` standar OCI, menggunakan PostgreSQL 17 standar (`DATABASE_URL`), dan mengakses media melalui antarmuka S3 generik (`FILESYSTEM_DISK=s3`). Jika perlu bermigrasi ke **DigitalOcean (`SGP1`)**, **AWS (`ap-southeast-3` Jakarta)**, atau **Google Cloud (`asia-southeast2` Jakarta / GKE via `deploy/k8s/`)**, tim cukup:
  1. Mem-build dan menjalankan citra container yang sama di target provider (`docker-compose.yml` atau manifest `deploy/k8s/`).
  2. Melakukan ekspor-impor database menggunakan `pg_dump` dan `pg_restore` ke instance PostgreSQL 17 baru.
  3. Menyinkronkan objek foto bucket menggunakan `aws s3 sync` / `rclone` dan memperbarui variabel lingkungan (`DATABASE_URL`, `AWS_ENDPOINT`, `AWS_BUCKET`).

### 4. Jadwal & Pemicu Peninjauan Ulang Keputusan
Keputusan arsitektur cloud ini ditinjau ulang secara berkala setiap **6 bulan** (akhir semester akademik) **atau lebih cepat** apabila salah satu pemicu berikut terjadi:
1. **Pemicu Beban & Performa:** Trafik harian rutin melampaui **> 5.000 pengguna/hari** atau lonjakan *viral burst* berulang **> 100 RPS** yang menuntut kluster autoscaling khusus atau CDN terdedikasi.
2. **Pemicu Biaya:** Total tagihan bulanan PaaS melampaui **`$150–$200/bulan`** (mendekati atau melebihi biaya IaaS/Serverless pada skala menengah).
3. **Pemicu Regulasi:** Terbitnya aturan turunan/kebijakan internal yayasan pasca-pemberlakuan penuh **PP 33/2026 (Januari 2027)** yang mensyaratkan penempatan seluruh data di wilayah hukum Indonesia (region Jakarta `ap-southeast-3` / `asia-southeast2`).
