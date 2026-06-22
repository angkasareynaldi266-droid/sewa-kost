// =====================================================================
// Konfigurasi NodeMCU ESP32 - pengontrol pintu (relay + solenoid)
// Edit nilai bertanda TODO sebelum upload.
// =====================================================================
#ifndef CONFIG_H
#define CONFIG_H

// --- WiFi ---
#define WIFI_SSID  "Noval"
#define WIFI_PASS  "TODO_ISI_PASSWORD_WIFI"   // TODO(MANUAL): isi password WiFi "Noval"

// --- Token akses pintu ---
// HARUS SAMA PERSIS dengan OPEN_TOKEN di face-service/.env
#define OPEN_TOKEN "c2ec8b16f666336a6f464f3e40190ed39d6168fd84caa938"

// --- Pin & timing ---
#define RELAY_PIN     23   // IN relay (low-level trigger) -> GPIO23
#define OPEN_SECONDS  5    // durasi solenoid terbuka (detik)

#endif // CONFIG_H
