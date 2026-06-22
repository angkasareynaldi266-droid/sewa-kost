// =====================================================================
// NodeMCU ESP32 - Pengontrol Pintu Kamar (Bantaran Kost)
// HTTP server kecil: GET /open?token=...  -> relay aktif N detik -> kunci.
// Relay 1-channel LOW-LEVEL TRIGGER: pin LOW = relay ON (solenoid 12V tarik).
// Serial: 115200.
// =====================================================================
#include <WiFi.h>
#include <WebServer.h>
#include "config.h"

WebServer server(80);

// --- Kontrol relay (low-level trigger) ---
void lockDoor()   { digitalWrite(RELAY_PIN, HIGH); } // relay OFF -> terkunci
void unlockPulse() {
  digitalWrite(RELAY_PIN, LOW);            // relay ON -> solenoid tertarik (terbuka)
  delay((unsigned long) OPEN_SECONDS * 1000UL);
  digitalWrite(RELAY_PIN, HIGH);           // relay OFF -> terkunci lagi
}

// --- Handler ---
void handleOpen() {
  String token = server.arg("token");
  if (token != OPEN_TOKEN) {
    Serial.println("[/open] token SALAH -> 401 unauthorized");
    server.send(401, "application/json", "{\"status\":\"unauthorized\"}");
    return;
  }
  Serial.printf("[/open] token cocok -> membuka solenoid %d detik\n", OPEN_SECONDS);
  // Balas dulu agar Face Service tidak menunggu seluruh durasi buka.
  server.send(200, "application/json", "{\"status\":\"opened\"}");
  unlockPulse();
  Serial.println("[/open] selesai -> terkunci kembali");
}

void handleRoot()     { server.send(200, "application/json", "{\"status\":\"ready\"}"); }
void handleNotFound() { server.send(404, "application/json", "{\"status\":\"not_found\"}"); }

void setup() {
  Serial.begin(115200);
  delay(300);

  pinMode(RELAY_PIN, OUTPUT);
  lockDoor();  // pastikan terkunci saat boot

  Serial.println();
  Serial.print("Menyambungkan WiFi");
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();
  Serial.print("NodeMCU siap di: http://");
  Serial.println(WiFi.localIP());
  Serial.println("Endpoint: GET /open?token=<OPEN_TOKEN>");

  server.on("/", handleRoot);
  server.on("/open", handleOpen);
  server.onNotFound(handleNotFound);
  server.begin();
}

void loop() {
  server.handleClient();
}
