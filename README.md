# Bantaran Kost
### Sistem Manajemen Kos + Kontrol Akses Pintu berbasis Face Recognition

Tugas Akhir D3 Teknik Telekomunikasi. Sistem sewa kos online (booking +
pembayaran simulasi) yang terintegrasi kontrol akses pintu kamar menggunakan
**face recognition** (Dlib ResNet-34, embedding 128-dim, Euclidean Distance,
threshold **0.6**, verifikasi 1:1).

---

## Arsitektur (3 komponen runtime)

```
[ Browser ]        [ ESP32-CAM Resepsionis ]   [ ESP32-CAM Pintu ]
     | HTTP                 | WiFi/HTTP                | WiFi/HTTP
     v                      v                          v
+--------------+  MySQL  +-------------------------------------+
| WEB APP (PHP)|<------->|     FACE SERVICE (Python/Flask)     |
| booking,bayar|         | deteksi+embedding+matching+keputusan|
| dashboard    |         +------------------+------------------+
+------+-------+                            | HTTP "buka"
       |                                    v
       +------------- MySQL <------ [ NodeMCU ESP32 ]--[Relay]--[Solenoid 12V]
```

- **WEB APP (PHP 8 + PDO, XAMPP/Apache):** auth, booking, pembayaran simulasi,
  dashboard resepsionis, halaman registrasi wajah.
- **FACE SERVICE (Python 3.10+ / Flask):** satu-satunya pemroses wajah
  (HOG → 68 landmark → alignment → ResNet-34 → embedding 128-dim → Euclidean →
  keputusan). Juga mengirim perintah buka pintu ke NodeMCU.
- **MySQL/MariaDB:** penyimpanan terpusat. Embedding disimpan sebagai JSON
  array 128 float (kompatibel PHP & Python).

---

## Struktur Folder

```
SEWA-KOST/
├── web-php/              # Aplikasi PHP (XAMPP)
│   ├── public/           # Entry point web + assets + uploads kamar
│   ├── src/              # Logika bisnis (Database, Auth, models)
│   ├── views/            # Template halaman
│   └── config/           # Loader .env + konfigurasi
├── face-service/         # Flask app (face recognition)
│   ├── recognition/      # Pipeline deteksi/embedding/matching
│   ├── models/           # File .dat Dlib (unduh manual, lihat README di dalam)
│   ├── requirements.txt
│   └── .env.example
├── firmware/
│   ├── esp32cam-resepsionis/
│   ├── esp32cam-pintu/
│   └── nodemcu-esp32/
├── database/
│   ├── schema.sql        # Struktur tabel
│   └── seed.sql          # Data awal (resepsionis + 2 kamar)
├── tools/                # Script uji (mock kamera, NodeMCU dummy, TAR/FAR)
├── docs/                 # Kontrak API (API.md)
├── .env.example          # Konfigurasi web app (PHP)
├── .gitignore
└── README.md
```

---

## Prasyarat

- **XAMPP** (Apache + MySQL/MariaDB) dengan **PHP 8.x**.
- **Python 3.10+** (untuk Face Service, mulai Fase 4).
- **Arduino IDE** (untuk firmware ESP32, mulai Fase 7).

---

## Setup Fase 0 (database + konfigurasi)

### 1. Letakkan proyek di folder XAMPP
Salin/clone repo ini ke `C:\xampp\htdocs\sewa-kost` (atau buat symlink).
Web app nanti diakses lewat folder `web-php/public`.

### 2. Buat & isi database
Jalankan via **phpMyAdmin** (Import `database/schema.sql` lalu `database/seed.sql`),
atau via command line:

```powershell
# Buat struktur tabel
C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
# Isi data awal (resepsionis + 2 kamar)
C:\xampp\mysql\bin\mysql.exe -u root < database\seed.sql
```

> Jika MySQL XAMPP punya password root, tambahkan `-p` lalu masukkan password.

### 3. Konfigurasi environment
```powershell
Copy-Item .env.example .env
Copy-Item face-service\.env.example face-service\.env
```
Sesuaikan `DB_PASS` dll bila perlu.

### 4. Verifikasi data awal
```powershell
C:\xampp\mysql\bin\mysql.exe -u root -e "USE bantaran_kost; SELECT id,nama,email,role FROM users; SELECT id,nomor_kamar,lantai,harga_bulanan,status FROM kamar;"
```

Harus muncul **1 resepsionis** dan **2 kamar** (101 & 102).

---

## Akun Seed

| Role        | Email                            | Password         |
|-------------|----------------------------------|------------------|
| Resepsionis | resepsionis@bantarankost.test    | resepsionis123   |

Akun penyewa dibuat lewat halaman **Register** (mulai Fase 1).

---

## Data Awal Kos

- **1 lantai**, **2 kamar**: nomor **101** & **102**.
- Harga seragam **Rp800.000 / bulan**.
- Status awal kedua kamar: `free`.

---

## Konfigurasi Penting (.env)

| Variabel            | Default                    | Keterangan                       |
|---------------------|----------------------------|----------------------------------|
| `DB_NAME`           | bantaran_kost              | Nama database                    |
| `FACE_THRESHOLD`    | 0.6                        | Ambang batas Euclidean Distance  |
| `FACE_SERVICE_URL`  | http://127.0.0.1:5000      | URL Face Service (Flask)         |
| `NODEMCU_IP`        | 192.168.1.50               | IP NodeMCU pengontrol pintu      |
| `MOCK_DOOR`         | true                       | Uji tanpa hardware NodeMCU       |

---

## Roadmap Pembangunan (per fase)

- [x] **Fase 0 — Setup:** struktur folder, README, `.env.example`, `schema.sql` + `seed.sql`.
- [ ] **Fase 1 — Web inti (PHP):** auth + role + layout + landing denah kamar + detail kamar.
- [ ] **Fase 2 — Booking:** form data diri KTP, simpan booking, update status kamar.
- [ ] **Fase 3 — Pembayaran (simulasi):** invoice, pilih metode, bukti berhasil.
- [ ] **Fase 4 — Face Service:** pipeline Dlib + Euclidean + endpoint + integrasi DB.
- [ ] **Fase 5 — Registrasi wajah online:** webcam 5 pose → `/register`.
- [ ] **Fase 6 — Dashboard resepsionis + check-in:** monitoring + `verify-checkin`.
- [ ] **Fase 7 — Firmware ESP32:** `.ino` + NodeMCU relay/solenoid + mock mode.
- [ ] **Fase 8 — Pengujian/evaluasi:** script TAR/FAR & waktu respon.

---

## Kontrak API

Lihat [`docs/API.md`](docs/API.md) untuk endpoint Face Service & kontrol NodeMCU.
