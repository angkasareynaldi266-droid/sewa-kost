// =====================================================================
// Konfigurasi ESP32-CAM - role PINTU (verifikasi wajah di depan kamar)
// Edit nilai bertanda TODO sebelum upload.
// =====================================================================
#ifndef CONFIG_H
#define CONFIG_H

// --- WiFi ---
#define WIFI_SSID  "Noval"
#define WIFI_PASS  "TODO_ISI_PASSWORD_WIFI"   // TODO(MANUAL): isi password WiFi "Noval"

// --- Face Service (laptop yang menjalankan Flask) ---
// Setara dengan FACE_SERVICE_URL = http://<ip-laptop>:5000
#define FACE_SERVICE_HOST "192.168.1.100"     // TODO(MANUAL): isi IP laptop (lihat ipconfig)
#define FACE_SERVICE_PORT 5000
#define FACE_SERVICE_PATH "/api/face/verify-door"

// --- Identitas kamar yang dijaga kamera ini ---
#define KAMAR_ID 1

// --- Pin ---
#define BUTTON_PIN    13   // tombol fisik ke GND (INPUT_PULLUP), aman utk AI-Thinker
#define FLASH_LED_PIN  4   // LED flash onboard (umpan balik granted/denied)

#endif // CONFIG_H
