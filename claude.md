# Brief Proyek untuk Claude Code
## Sistem Manajemen Kos "Bantaran Kost" + Kontrol Akses Pintu berbasis Face Recognition

> Pakai dokumen ini sebagai konteks utama. Simpan di root repo (boleh di-rename `CLAUDE.md`). Bangun proyek **bertahap per fase**, dan di akhir tiap fase berikan cara menjalankan + uji.

---

## 1. Konteks & Tujuan
Saya mahasiswa D3 Teknik Telekomunikasi mengerjakan Tugas Akhir. Saya ingin membangun **sistem sewa kos online berbasis website** yang terintegrasi dengan **kontrol akses pintu kamar menggunakan face recognition**. Sistem mengelola: pemesanan kamar (booking), pembayaran digital (simulasi), data penyewa, monitoring status sewa, dan membuka pintu kamar secara otomatis hanya untuk penyewa terverifikasi yang status sewanya aktif.

Metode face recognition: **Dlib Face Embedding berbasis ResNet‑34** menghasilkan vektor **128 dimensi**, dicocokkan dengan **Euclidean Distance**, ambang batas (threshold) **0.6** (default Dlib). Pendekatan: **face verification 1:1**.

## 2. Ruang Lingkup & Batasan (WAJIB dipatuhi)
- Hanya skema **sewa bulanan**.
- **Pembayaran = SIMULASI / dummy** (transfer bank / e‑wallet / QRIS hanya tampilan + verifikasi simulasi). JANGAN integrasi gateway pembayaran nyata.
- Biometrik **hanya wajah** (tanpa sidik jari / kartu).
- Skala **prototipe** (pengujian terbatas).
- Threshold Euclidean **0.6**, embedding **128‑dim**, model Dlib: `shape_predictor_68_face_landmarks.dat` (68 landmark + alignment) dan `dlib_face_recognition_resnet_model_v1.dat` (ResNet‑34). Model **pretrained, tidak dilatih ulang**.

## 3. Arsitektur (client–server, 3 komponen runtime)
```
[ Browser Penyewa/Resepsionis ]      [ ESP32-CAM Resepsionis ]   [ ESP32-CAM Pintu ]
            |  (HTTP)                          |  (HTTP/WiFi)             |  (HTTP/WiFi)
            v                                  v                          v
   +------------------+   pakai DB    +----------------------------------------+
   |  WEB APP (PHP)   |<------------->|     FACE SERVICE (Python / Flask)      |
   | booking,bayar,   |   MySQL       | deteksi+embedding+matching+keputusan   |
   | dashboard, UI    |               +----------------------+-----------------+
   +--------+---------+                                      | (HTTP perintah buka)
            |                                                v
            +------------------ MySQL <------------- [ NodeMCU ESP32 ]--[Relay]--[Solenoid Door Lock]
```
- **WEB APP (PHP)**: semua halaman + logika bisnis (auth, booking, pembayaran simulasi, dashboard resepsionis, halaman registrasi wajah).
- **FACE SERVICE (Python/Flask)**: satu-satunya pemroses wajah (deteksi HOG → 68 landmark → alignment → ResNet‑34 → embedding 128‑dim → Euclidean → keputusan). Juga yang mengirim perintah buka pintu ke NodeMCU.
- **MySQL**: penyimpanan terpusat, dibaca oleh kedua service.
- Penyimpanan embedding: **JSON array 128 float** (kolom JSON/TEXT) agar kompatibel PHP & Python.

## 4. Tech Stack (dikunci agar cocok dengan laporan TA)
- Web backend: **PHP 8** (native, pakai **PDO** + prepared statements), dijalankan via **Apache/XAMPP**.
- Frontend: **HTML5 + CSS3 + JavaScript** (webcam pakai `getUserMedia`). Boleh CSS sederhana sendiri, tanpa framework berat.
- Face service: **Python 3.10+**, **Flask**, **dlib** / **face_recognition**, **OpenCV**, **NumPy**.
- Database: **MySQL** (kompatibel MariaDB XAMPP).
- Firmware: **Arduino (C++)** untuk ESP32‑CAM (AI‑Thinker) & NodeMCU ESP32 (`.ino`).
- Konfigurasi via **.env** (sediakan `.env.example`).

## 5. Struktur Folder yang Diharapkan (monorepo)
Usulkan struktur, contoh:
```
/web-php/            # aplikasi PHP (public/, src/, views/, config/)
/face-service/       # Flask app (app.py, recognition/, models/, requirements.txt)
/firmware/
   esp32cam-resepsionis/
   esp32cam-pintu/
   nodemcu-esp32/
/database/           # schema.sql, seed.sql
/tools/              # script uji (TAR/FAR, response time, mock kamera)
/docs/               # catatan, kontrak API
.env.example
README.md
```

## 6. Skema Database (rancang & buat `schema.sql`)
Minimal tabel berikut (sesuaikan/tambah jika perlu):
- **users**: `id, nama, email (unik), password_hash, role (enum: penyewa|resepsionis|admin), created_at`.
- **penyewa_profil**: `id, user_id (FK), nik, tanggal_lahir, asal, status (enum: mahasiswa|pekerja)`.
- **kamar**: `id, nomor_kamar, lantai, harga_bulanan, status (enum: free|booked|full), deskripsi, fasilitas (text/json), foto_path`.
- **booking**: `id, user_id (FK), kamar_id (FK), tanggal_booking, tanggal_masuk, status (enum: menunggu_pembayaran|menunggu_checkin|aktif|selesai|batal), created_at`.
- **pembayaran**: `id, booking_id (FK), metode (enum: transfer|ewallet|qris), jumlah, status (enum: pending|berhasil|gagal), waktu_transaksi, kode_booking`.
- **wajah**: `id, user_id (FK), booking_id (FK), embedding (JSON 128 float), tipe (enum: referensi_online|final_verified), pose (nullable), created_at`.
- **akses_log**: `id, user_id (nullable), kamar_id (nullable), lokasi (enum: resepsionis|pintu), hasil (enum: granted|denied), jarak_euclidean, alasan, waktu`.

## 7. Modul & Fitur

### 7a. Website Penyewa
1. **Landing page**: denah/peta kamar Lantai 1 & Lantai 2, tiap kamar berwarna sesuai status (mis. hijau=free, abu=booked, merah=full). Tampilkan info kos + peraturan.
2. **Detail kamar** (saat ikon kamar diklik): foto, nomor & lantai, harga/bulan, fasilitas, tombol **Booking**.
3. **Auth**: register & login penyewa.
4. **Booking**: form **Data Diri sesuai KTP** (Nama, NIK, Tanggal Lahir, Asal, Status [Mahasiswa/Pekerja], Tanggal Masuk Kos). Validasi → simpan booking `menunggu_pembayaran` → kamar jadi `booked`.
5. **Registrasi Wajah Online**: ambil **5 foto** via webcam (depan, kiri 45°, kanan 45°, senyum, pencahayaan berbeda) → kirim ke Face Service → simpan embedding `referensi_online`.
6. **Pembayaran (simulasi)**: halaman tagihan (kode booking, total, metode transfer/e‑wallet/QRIS), proses bayar simulasi, verifikasi simulasi → status `menunggu_checkin` → halaman **bukti pembayaran berhasil** (ditunjukkan saat check‑in).

### 7b. Website Resepsionis
1. **Dashboard monitoring**: grid kamar per lantai + data penghuni tiap kamar (foto + identitas + status sewa).
2. **Verifikasi check‑in**: ambil wajah live (ESP32‑CAM resepsionis; saat dev sediakan mode upload gambar) → Face Service cocokkan dengan `referensi_online` → jika cocok (≤0.6): status sewa jadi **aktif** + simpan **final_verified**.

### 7c. Face Service (Python/Flask) — inti pengenalan wajah
Pipeline: terima citra → **HOG detector** deteksi wajah → bila tidak ada wajah, kembalikan error → **68 landmark** (`shape_predictor_68_face_landmarks.dat`) → **face alignment** → **ResNet‑34** (`dlib_face_recognition_resnet_model_v1.dat`) → **embedding 128‑dim** → **Euclidean Distance** vs referensi → keputusan threshold **0.6**.

### 7d. Firmware ESP32
- **ESP32‑CAM Resepsionis** & **ESP32‑CAM Pintu**: ambil citra → POST ke Face Service via WiFi.
- **NodeMCU ESP32**: terima perintah buka → aktifkan relay → solenoid terbuka (durasi mis. 5 detik) → kunci kembali.
- Sediakan **mock mode**/script agar bisa diuji tanpa hardware (script di `/tools` yang mengirim gambar ke endpoint, dan endpoint NodeMCU dummy).

## 8. Kontrak API (antar komponen)
Face Service menerima citra sebagai **multipart file** (untuk ESP32) **atau** `image_base64` (untuk browser).

- `POST /api/face/register`
  body: `{ user_id, booking_id, pose, image }` → embed + simpan `referensi_online`. Return `{ success, message }`.
- `POST /api/face/verify-checkin`
  body: `{ image, device_id }` → cari booking `menunggu_checkin` (tanggal masuk = hari ini) milik kandidat, hitung Euclidean vs `referensi_online`; jika min ≤ 0.6 → set booking `aktif`, simpan `final_verified`. Return `{ matched, user_id, distance }`.
- `POST /api/face/verify-door`
  body: `{ image, kamar_id }` → ambil `final_verified` penyewa kamar tsb, hitung Euclidean, cek status sewa `aktif`; jika cocok & aktif → panggil NodeMCU buka pintu, tulis `akses_log`. Return `{ access: "granted"|"denied", distance, reason }`.
- **Kontrol NodeMCU** (rekomendasi paling sederhana): NodeMCU jadi HTTP server kecil dengan `GET /open?token=...` → relay aktif N detik. Face Service memanggil `http://<NODEMCU_IP>/open`. (Alternatif jika IP tidak stabil: NodeMCU polling `GET /api/door/<kamar_id>/command`.)

## 9. Konfigurasi Hardware (dari laporan, untuk firmware)
- **NodeMCU ESP32**: VCC 5V, GND, **relay IN → GPIO23**.
- **Relay 1 channel (low-level trigger, optocoupler, VCC 5V)**: `COM → 12V(+)`, `NO → Solenoid(+)`, `NC → -`.
- **Solenoid Door Lock (12V DC, tipe tarik)**: `(+) → Relay COM→NO`, `(-) → GND power supply 12V`.
- **ESP32‑CAM AI‑Thinker**: VCC 5V, GND, GPIO0 (mode flashing), RESET, kamera OV2640 built‑in.
- **Power supply**: jalur **terpisah** — 5V untuk ESP32‑CAM & NodeMCU, 12V untuk solenoid; common ground.

## 10. Parameter Pengujian (sediakan script di `/tools`)
Sesuai Tabel 3.4 laporan: uji sistem booking, pembayaran, penyimpanan data wajah, pengambilan citra, verifikasi check‑in, autentikasi pintu, **akurasi face recognition (hitung TAR — True Acceptance Rate & FAR — False Acceptance Rate)**, kontrol akses pintu, dan **waktu respon** (dari citra diambil sampai solenoid aktif). Buat script evaluasi sederhana yang membaca folder sampel wajah, menghitung Euclidean Distance terhadap referensi, lalu melaporkan TAR/FAR pada threshold 0.6 dan rata‑rata waktu proses.

## 11. Rencana Build Bertahap (kerjakan urut, konfirmasi tiap akhir fase)
- **Fase 0 — Setup**: struktur folder, `README`, `.env.example`, `schema.sql` + `seed.sql`, instruksi jalan (XAMPP untuk PHP; venv untuk Flask). Seed: 1 akun resepsionis, beberapa kamar Lantai 1 & 2, harga contoh Rp800.000/bulan.
- **Fase 1 — Web inti (PHP)**: auth + role + layout + landing denah kamar (warna status) + detail kamar dari DB.
- **Fase 2 — Booking**: form data diri KTP, simpan booking `menunggu_pembayaran`, update status kamar.
- **Fase 3 — Pembayaran (simulasi)**: invoice, pilih metode, verifikasi simulasi → `menunggu_checkin`, halaman bukti berhasil.
- **Fase 4 — Face Service**: pipeline Dlib + Euclidean + threshold 0.6, endpoint, integrasi DB, unit test dengan gambar sampel. (Beri instruksi mendapatkan 2 file model `.dat`.)
- **Fase 5 — Registrasi wajah online**: webcam 5 pose di browser → kirim ke `/register`.
- **Fase 6 — Dashboard resepsionis + check‑in**: monitoring kamar + verifikasi `verify-checkin` (dev: via upload), aktivasi sewa, simpan final reference.
- **Fase 7 — Firmware ESP32**: `.ino` ESP32‑CAM (resepsionis & pintu) + NodeMCU (relay/solenoid) + config WiFi/server IP + mock mode tanpa hardware.
- **Fase 8 — Pengujian/evaluasi**: script TAR/FAR & waktu respon, logging, dokumentasikan di README.

## 12. Konvensi & Kualitas
- Konfigurasi sensitif via `.env` (DB, `FACE_THRESHOLD=0.6`, `FACE_SERVICE_URL`, `NODEMCU_IP`). Jangan hardcode.
- Kode bahasa Inggris, komentar boleh bahasa Indonesia.
- Keamanan dasar: hash password, validasi input, PDO prepared statements (cegah SQL injection).
- Embedding disimpan sebagai JSON array 128 float.
- Prototipe tapi rapi & terstruktur; sertakan cara menjalankan tiap komponen di README.

## 13. Cara Mulai
1. Ringkas pemahamanmu + **usulkan struktur folder & skema DB final**, lalu tunggu konfirmasi saya.
2. Lanjut **Fase 0**, beri perintah setup + cara jalan.
3. Lanjut fase berikutnya satu per satu. Jika ada keputusan yang ambigu (mis. detail seed kamar, jumlah kamar per lantai), tanyakan singkat ke saya sebelum lanjut.