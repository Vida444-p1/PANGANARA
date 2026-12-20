# Panganara — Platform Edukasi Pangan

![Logo Panganara](assets/logo-panangaraku.png)

Panganara adalah platform edukasi pangan yang membantu pengguna memahami informasi pada produk makanan dan minuman. Melalui fitur analisis label, pemeriksaan fakta, berita pangan, dan personalisasi, pengguna dapat memperoleh informasi yang lebih mudah dipahami sebagai bahan pertimbangan dalam memilih produk pangan.

> **Proyek akademik — Expo Semester 3**  
> Dikembangkan oleh **Tim SUKI NGODING**.

## Fitur Utama

### 1. Cek Label
- Memasukkan informasi produk, jenis produk, takaran saji, dan jumlah sajian per kemasan.
- Memasukkan kandungan energi, protein, lemak, lemak jenuh, gula, natrium, serta komposisi produk.
- Menampilkan analisis kandungan berdasarkan data yang dimasukkan.
- Memberikan catatan yang disesuaikan dengan profil dan preferensi pengguna.
- Mendukung saran berbantuan AI apabila Gemini API telah dikonfigurasi.

### 2. Cek Fakta
- Memeriksa klaim atau pertanyaan seputar makanan, nutrisi, dan keamanan pangan.
- Menghasilkan ringkasan jawaban dan penilaian/verdict.
- Menyertakan sumber pendukung yang dapat ditelusuri apabila tersedia.
- Menyimpan sesi dan riwayat percakapan pemeriksaan fakta untuk akun pengguna.
- Menggunakan Gemini API serta pencarian referensi ilmiah melalui Europe PMC.

### 3. Cek Berita
- Mengambil berita dari feed RSS yang dikonfigurasi pada aplikasi.
- Menampilkan informasi berita beserta tautan ke sumber aslinya.
- Mengolah dan menyimpan cache berita agar pemuatan berikutnya lebih efisien.

### 4. Personalisasi
- Menyimpan informasi alergi makanan.
- Menyimpan kondisi kesehatan yang dipilih pengguna.
- Mengatur tujuan pengguna, makanan yang ingin dihindari, dan kebutuhan nutrisi.
- Menggunakan profil tersebut untuk menyesuaikan catatan pada fitur Cek Label dan Cek Fakta.

### 5. Akun Pengguna
- Registrasi dan login.
- Verifikasi email.
- Lupa kata sandi dan pengaturan ulang kata sandi.
- Penyimpanan profil dan riwayat fitur berdasarkan akun.

## Teknologi

| Bagian | Teknologi |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP 8.2 |
| Web server | Apache |
| Database | MySQL 8.0 |
| Email | PHPMailer |
| AI | Google Gemini API |
| Referensi ilmiah | Europe PMC |
| Container | Docker dan Docker Compose |
| Penyimpanan | Service penyimpanan lokal/container yang disertakan di folder `storage/` |

## Struktur Proyek

```text
panganara/
├── api/                 # Endpoint API untuk fitur aplikasi
├── assets/              # Logo, favicon, dan aset visual
├── auth/                # Proses autentikasi dan analisis label
├── config/              # Konfigurasi aplikasi, database, AI, email, dan storage
├── css/                 # Stylesheet
├── database/            # SQL inisialisasi dan struktur database
├── js/                  # JavaScript frontend
├── pages/               # Halaman PHP aplikasi
├── storage/             # Service penyimpanan
├── .env                 # Konfigurasi lokal dan rahasia (tidak di-commit)
├── composer.json        # Daftar dependensi PHP
├── composer.lock        # Versi dependensi PHP yang terkunci
├── Dockerfile           # Image aplikasi PHP-Apache
└── docker-compose.yml   # Konfigurasi service aplikasi
```

## Persyaratan

Untuk menjalankan aplikasi menggunakan Docker:
- Docker Desktop atau Docker Engine.
- Docker Compose.
- Composer 2 untuk memasang dependensi PHP sebelum membangun container.

## Cara Menjalankan Secara Lokal

### 1. Clone repository

```bash
git clone https://github.com/USERNAME/REPOSITORY.git
cd REPOSITORY
```

Ganti `USERNAME/REPOSITORY` dengan alamat repository GitHub tim.

### 2. Pasang dependensi PHP

```bash
composer install
```

Perintah ini akan membuat folder `vendor/` berdasarkan `composer.lock`.

### 3. Buat file `.env`

Buat file bernama `.env` di direktori utama proyek. Isi dengan konfigurasi lokal milik masing-masing developer. Contoh berikut hanya menggunakan nilai pengembangan; sesuaikan kredensial dan port dengan lingkungan masing-masing.

```env
APP_PORT=8080
APP_URL=http://localhost:8080

DB_NAME=panganara
DB_USER=panganara
DB_PASS=ganti_dengan_password_database
DB_ROOT_PASSWORD=ganti_dengan_password_root
DB_EXTERNAL_PORT=3307

STORAGE_BUCKET=panganara
STORAGE_ACCESS_KEY=ganti_dengan_access_key
STORAGE_SECRET_KEY=ganti_dengan_secret_key
STORAGE_API_PORT=9000

GEMINI_API_KEY=
GEMINI_MODEL=gemini-2.5-flash
```

Jangan memasukkan file `.env` ke Git. Setiap anggota tim membuat `.env` masing-masing berdasarkan konfigurasi lokalnya. `GEMINI_API_KEY` dapat dikosongkan, tetapi fitur yang memerlukan Gemini tidak akan aktif sampai API key diisi.

### 4. Jalankan aplikasi

```bash
docker compose up -d --build
```

Setelah semua service berjalan, buka:

```text
http://localhost:8080
```

Untuk melihat status container:

```bash
docker compose ps
```

Untuk melihat log aplikasi:

```bash
docker compose logs -f dashboard
```

Untuk menghentikan service tanpa menghapus data volume:

```bash
docker compose down
```

> **Perhatian:** `docker compose down -v` akan menghapus volume Docker, termasuk data database dan storage lokal. Jangan jalankan perintah tersebut kecuali memang ingin menghapus data pengembangan.

## Database

Struktur database utama berada di `database/init.sql`. File tersebut membuat tabel yang digunakan aplikasi, antara lain:

- `users`
- `user_profiles`
- `fact_check_sessions`
- `fact_check_messages`
- `label_analyses`

Pada konfigurasi Docker Compose, `database/init.sql` dipasang sebagai skrip inisialisasi MySQL. Skrip inisialisasi MySQL umumnya dijalankan ketika volume database pertama kali dibuat dan masih kosong. Jika volume database sudah berisi data, perubahan pada file SQL tidak otomatis diterapkan ke database yang sedang berjalan.

## Konfigurasi Layanan Eksternal

- **Google Gemini API:** diperlukan untuk respons AI pada fitur yang menggunakannya. Simpan API key di environment variable `GEMINI_API_KEY`, bukan di source code.
- **Email/SMTP:** proses verifikasi email dan reset kata sandi membutuhkan konfigurasi SMTP yang valid. Sebelum repository dibagikan, pastikan kredensial SMTP dipindahkan ke environment variable dan tidak ada password atau App Password yang tertulis langsung di file PHP maupun Docker Compose.
- **Europe PMC:** digunakan sebagai sumber referensi ilmiah pada proses pemeriksaan fakta.

## Kolaborasi Tim dengan Git

Agar semua anggota menggunakan versi kode yang sama:

1. Setiap anggota melakukan `git clone` satu kali.
2. Sebelum mulai mengerjakan, jalankan `git pull` untuk mengambil perubahan terbaru.
3. Kerjakan perubahan pada branch masing-masing.
4. Simpan perubahan dengan `git add`, `git commit`, lalu `git push`.
5. Gabungkan perubahan ke branch utama melalui Pull Request setelah ditinjau tim.

Jangan melakukan commit terhadap `.env`, API key, password, data pengguna, atau file hasil build/dependensi yang tidak diperlukan.

## Catatan dan Batasan

- Hasil Cek Label bergantung pada kelengkapan dan ketepatan data yang dimasukkan pengguna.
- Informasi dan saran pada aplikasi ditujukan untuk edukasi, bukan diagnosis atau pengganti konsultasi tenaga kesehatan maupun ahli gizi.
- Fitur berbantuan AI membutuhkan koneksi internet dan konfigurasi API yang sesuai.
- Ketersediaan berita bergantung pada feed RSS dan sumber eksternal yang digunakan aplikasi.

## Tim Pengembang

**SUKI NGODING** — Proyek Expo Semester 3.

| Nama | Peran |
|---|---|
| Vida Rizki Prasetyo | Project Manager |
| Ahmad Dzulfikar T H | Frontend Developer |
| Tubagus Zaina Al-Arifin Bahri | Backend Developer |
| Achsan Ariansyah H | System Architect |
| Muhammad Lutfi Fazlullah | QA Engineer |
