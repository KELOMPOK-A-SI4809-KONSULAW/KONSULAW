# KONSULAW

## Daftar Akun Dummy

Seluruh akun dummy di bawah ini berasal dari seeder `database/seeders/UserSeeder.php`, `database/seeders/AdvokatSeeder.php`, dan `database/seeders/WilayahSeeder.php` (dijalankan melalui `database/seeders/DatabaseSeeder.php` dengan perintah `php artisan db:seed`). Semua akun menggunakan password default `password123`.

### 1. Akun Admin

| Nama | Email | Password | No. HP | Role | Status Akun | Status Ekonomi | Wilayah |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Administrator Konsulaw | `admin@konsulaw.id` | `password123` | `081234567890` | `admin` | `aktif` | `reguler` | Provinsi pertama (`Jawa Barat`) |

### 2. Akun Masyarakat

| Nama | Email | Password | No. HP | Role | Status Akun | Status Ekonomi | Wilayah |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Budi Santoso | `budi.santoso@gmail.com` | `password123` | `085712345678` | `masyarakat` | `aktif` | `reguler` | Desa/Kelurahan pertama (`Desa Lengkong`) |
| Siti Aminah | `siti.aminah@gmail.com` | `password123` | `085812345679` | `masyarakat` | `aktif` | `pro_bono` | Desa/Kelurahan pertama (`Desa Lengkong`) |

### 3. Akun Advokat

Semua akun advokat memiliki `role = advokat`, `status_akun = aktif`, `status_ekonomi = null`, `status_verifikasi = terverifikasi`, `ketersediaan = true`, serta dokumen kredensial (`KTA`, `BAS`, `Ijazah`) berstatus `valid`.

| Nama | Email | Password | No. HP | Wilayah User | Wilayah Praktik | Bidang Hukum | No. KTA / Lisensi | No. BAS | Tahun Mulai Praktik | Tarif Konsultasi | Kuota Pro Bono |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| Ratna Sembiring, S.H. | `ratna.advokat@konsulaw.id` | `password123` | `081298765431` | `Kabupaten Bandung` *(awal di `UserSeeder`: `Kab. Karo`)* | `Kabupaten Bandung`, `Kota Bandung` | `Hukum Pertanahan & Agraria Desa`, `Hukum Perdata` | `KTA-PERADI-2024-0891` | `BAS-PT-BDG-2019-0412` | `2019` | Rp150.000 (`150000.00`) | `5` |
| Yohanes Bria, S.H., M.H. | `yohanes.advokat@konsulaw.id` | `password123` | `081298765432` | `Kupang` | `Kupang`, `Nusa Tenggara Timur` | `Hukum Ketenagakerjaan` | `KTA-KAI-2023-1102` | `BAS-PT-KPG-2018-0911` | `2018` | Rp250.000 (`250000.00`) | `4` |
| Siti Nurhaliza, S.H. | `siti.advokat@konsulaw.id` | `password123` | `081298765433` | `Kab. Garut` | `Kab. Garut`, `Kabupaten Bandung` | `Hukum Keluarga & Waris`, `Hukum Perdata` | `KTA-PERADI-2025-0144` | `BAS-PT-BDG-2021-0322` | `2021` | Rp200.000 (`200000.00`) | `6` |
| Ahmad Fadillah, S.H. | `ahmad.advokat@konsulaw.id` | `password123` | `081298765434` | `Kota Jakarta Selatan` *(awal di `UserSeeder`: `Kabupaten Bandung`)* | `Kota Jakarta Selatan`, `DKI Jakarta` | `Hukum Pidana` | `KTA-PERADI-2022-7712` | `BAS-PT-JKT-2017-0801` | `2017` | Rp175.000 (`175000.00`) | `3` |
| Dewi Lestari, S.H., LL.M. | `dewi.advokat@konsulaw.id` | `password123` | `081298765435` | `Kota Bandung` | `Kota Bandung`, `Jawa Barat` | `Hukum Bisnis & UMKM` | `KTA-PERADI-2021-5541` | `BAS-PT-BDG-2016-0119` | `2016` | Rp220.000 (`220000.00`) | `5` |
| Bambang Prakoso, S.H. | `bambang.advokat@konsulaw.id` | `password123` | `081298765436` | `Kota Jakarta Pusat` | `Kota Jakarta Pusat`, `Kota Jakarta Selatan` | `Hukum Pertanahan & Agraria Desa`, `Hukum Bisnis & UMKM` | `KTA-IKADIN-2020-3329` | `BAS-PT-JKT-2015-0678` | `2015` | Rp280.000 (`280000.00`) | `2` |
