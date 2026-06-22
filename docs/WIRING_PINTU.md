# Wiring Pintu — Bantaran Kost (role PINTU)

Mengacu Tabel 3.3 brief. **2 board berbeda**: NodeMCU ESP32 (pengontrol pintu)
dan ESP32-CAM (verifikasi wajah). Tidak terhubung kabel langsung — komunikasi
lewat WiFi (Face Service di laptop sebagai perantara).

```
[ESP32-CAM]  --WiFi-->  [Laptop: Face Service :5000]  --WiFi(HTTP /open)-->  [NodeMCU]
   tombol GPIO13                 verify-door                                    relay GPIO23
                                                                                    |
                                                                          [Relay] -> [Solenoid 12V]
```

---

## A. NodeMCU ESP32 → Relay → Solenoid

| Dari | Ke | Catatan |
|------|----|---------|
| NodeMCU **GPIO23** | Relay **IN** | sinyal kontrol (low-level trigger) |
| NodeMCU **5V / VIN** | Relay **VCC** | suplai logika relay |
| NodeMCU **GND** | Relay **GND** | ground bersama |
| PSU 12V **(+)** | Relay **COM** | sumber daya solenoid |
| Relay **NO** | Solenoid **(+)** | NO = Normally Open |
| Solenoid **(–)** | PSU 12V **(–) / GND** | — |
| PSU 12V **GND** | NodeMCU **GND** | **WAJIB common ground** |

Logika relay (low-level trigger): pin **LOW = relay ON** (solenoid tertarik =
**terbuka**); pin **HIGH = relay OFF** (**terkunci**). Saat boot firmware
memaksa HIGH (terkunci). `/open` menahan LOW selama `OPEN_SECONDS` (default 5s).

> Solenoid tipe **tarik (fail-secure)**: tanpa daya = terkunci.

---

## B. ESP32-CAM (AI-Thinker)

| Dari | Ke | Catatan |
|------|----|---------|
| Tombol fisik kaki 1 | **GPIO13** | `INPUT_PULLUP` |
| Tombol fisik kaki 2 | **GND** | ditekan = LOW |
| (LED flash onboard) | **GPIO4** | umpan balik granted/denied (sudah onboard) |
| 5V | **5V** | suplai ESP32-CAM |
| GND | **GND** | — |

Saat flashing: jumper **GPIO0 → GND**, lalu lepas & reset untuk run.

---

## C. Catatan Daya (PENTING)

- **Jalur 5V dan 12V HARUS dari sumber terpisah**: 5V untuk ESP32-CAM & NodeMCU,
  12V khusus solenoid. Solenoid menarik arus besar & menimbulkan lonjakan.
- **Semua ground disatukan** (common ground): GND 5V, GND NodeMCU, GND PSU 12V.
- Disarankan dioda flyback pada solenoid (jika modul relay belum ada proteksi).

---

## D. Checklist sebelum nyalakan

- [ ] 5V dan 12V dari adaptor/PSU **terpisah**.
- [ ] Common ground terpasang (NodeMCU GND ↔ PSU 12V GND).
- [ ] Relay IN di **GPIO23** NodeMCU.
- [ ] COM=12V(+), NO=Solenoid(+), Solenoid(–)=GND 12V.
- [ ] Tombol ESP32-CAM di **GPIO13**↔GND.
- [ ] `OPEN_TOKEN` di `firmware/nodemcu/config.h` = `OPEN_TOKEN` di `face-service/.env`.
- [ ] IP laptop benar di `firmware/esp32cam/config.h` (`FACE_SERVICE_HOST`).
