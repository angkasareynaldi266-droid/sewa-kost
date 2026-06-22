# Kontrak API — Bantaran Kost

Komunikasi antar komponen. Face Service (Flask) menerima citra sebagai
**multipart file** (untuk ESP32-CAM) **atau** field `image_base64` (untuk browser).

Base URL Face Service: `http://127.0.0.1:5000`

---

## 1. `POST /api/face/register`
Registrasi wajah online (5 pose). Menghitung embedding & menyimpan sebagai
`referensi_online`.

**Request (JSON / multipart):**
```json
{ "user_id": 1, "booking_id": 3, "pose": "depan", "image_base64": "<...>" }
```

**Response:**
```json
{ "success": true, "message": "Embedding tersimpan" }
```

---

## 2. `POST /api/face/verify-checkin`
Verifikasi check-in di resepsionis. Mencari booking `menunggu_checkin`
(tanggal_masuk = hari ini), bandingkan Euclidean vs `referensi_online`.
Jika min distance ≤ 0.6 → booking jadi `aktif`, simpan `final_verified`.

**Request:**
```json
{ "image_base64": "<...>", "device_id": "resepsionis-01" }
```

**Response:**
```json
{ "matched": true, "user_id": 1, "distance": 0.41 }
```

---

## 3. `POST /api/face/verify-door`
Verifikasi di pintu kamar. Ambil `final_verified` penyewa kamar tsb, hitung
Euclidean, cek status sewa `aktif`. Jika cocok & aktif → panggil NodeMCU buka
pintu, tulis `akses_log`.

**Request:**
```json
{ "image_base64": "<...>", "kamar_id": 1 }
```

**Response:**
```json
{ "access": "granted", "distance": 0.38, "reason": "ok" }
```

---

## 4. Kontrol NodeMCU (door controller)
NodeMCU menjadi HTTP server kecil. Face Service memanggil:

```
GET http://<NODEMCU_IP>/open?token=<NODEMCU_TOKEN>
```

→ relay aktif `DOOR_OPEN_SECONDS` detik → solenoid terbuka → kunci kembali.

**Alternatif (jika IP NodeMCU tidak stabil):** polling
`GET /api/door/<kamar_id>/command` di Web/Face Service.

---

## Catatan
- Threshold Euclidean = **0.6** (config `FACE_THRESHOLD`).
- Embedding = **array 128 float** (JSON).
- Bila tidak ada wajah terdeteksi (HOG), kembalikan error `{ "success": false, "message": "wajah tidak terdeteksi" }`.
