// =====================================================================
// ESP32-CAM AI-Thinker - role PINTU (Bantaran Kost)
// Tekan tombol (GPIO13) -> ambil 1 frame JPEG -> POST multipart "image"
// ke Face Service /api/face/verify-door (kamar_id) -> tampilkan hasil.
// LED flash (GPIO4): 1x kedip = granted, 3x kedip cepat = denied.
// Serial: 115200.
// =====================================================================
#include "esp_camera.h"
#include <WiFi.h>
#include "board_config.h"
#include "config.h"

// ---------------------------------------------------------------------
// Inisialisasi kamera (AI-Thinker)
// ---------------------------------------------------------------------
bool initCamera() {
  camera_config_t config;
  config.ledc_channel = LEDC_CHANNEL_0;
  config.ledc_timer   = LEDC_TIMER_0;
  config.pin_d0 = Y2_GPIO_NUM;   config.pin_d1 = Y3_GPIO_NUM;
  config.pin_d2 = Y4_GPIO_NUM;   config.pin_d3 = Y5_GPIO_NUM;
  config.pin_d4 = Y6_GPIO_NUM;   config.pin_d5 = Y7_GPIO_NUM;
  config.pin_d6 = Y8_GPIO_NUM;   config.pin_d7 = Y9_GPIO_NUM;
  config.pin_xclk = XCLK_GPIO_NUM;   config.pin_pclk = PCLK_GPIO_NUM;
  config.pin_vsync = VSYNC_GPIO_NUM; config.pin_href = HREF_GPIO_NUM;
  config.pin_sccb_sda = SIOD_GPIO_NUM; config.pin_sccb_scl = SIOC_GPIO_NUM;
  config.pin_pwdn = PWDN_GPIO_NUM;   config.pin_reset = RESET_GPIO_NUM;
  config.xclk_freq_hz = 20000000;
  config.pixel_format = PIXFORMAT_JPEG;

  if (psramFound()) {
    config.frame_size   = FRAMESIZE_VGA;   // 640x480
    config.jpeg_quality = 12;
    config.fb_count     = 2;
  } else {
    config.frame_size   = FRAMESIZE_QVGA;  // 320x240
    config.jpeg_quality = 15;
    config.fb_count     = 1;
  }

  esp_err_t err = esp_camera_init(&config);
  if (err != ESP_OK) {
    Serial.printf("Init kamera GAGAL: 0x%x\n", err);
    return false;
  }
  return true;
}

// ---------------------------------------------------------------------
// Umpan balik LED
// ---------------------------------------------------------------------
void blink(int times, int onMs, int offMs) {
  for (int i = 0; i < times; i++) {
    digitalWrite(FLASH_LED_PIN, HIGH); delay(onMs);
    digitalWrite(FLASH_LED_PIN, LOW);  delay(offMs);
  }
}

// ---------------------------------------------------------------------
// Kirim frame ke Face Service (multipart/form-data), kembalikan body respons
// ---------------------------------------------------------------------
String sendVerifyDoor(camera_fb_t *fb) {
  WiFiClient client;
  Serial.printf("Menghubungi Face Service %s:%d ...\n", FACE_SERVICE_HOST, FACE_SERVICE_PORT);
  if (!client.connect(FACE_SERVICE_HOST, FACE_SERVICE_PORT)) {
    Serial.println("Koneksi ke Face Service GAGAL");
    return "";
  }

  String boundary = "----BantaranKostBoundary";
  // Bagian field kamar_id + header file image
  String head = "--" + boundary + "\r\n"
                "Content-Disposition: form-data; name=\"kamar_id\"\r\n\r\n"
                + String(KAMAR_ID) + "\r\n"
                "--" + boundary + "\r\n"
                "Content-Disposition: form-data; name=\"image\"; filename=\"door.jpg\"\r\n"
                "Content-Type: image/jpeg\r\n\r\n";
  String tail = "\r\n--" + boundary + "--\r\n";

  uint32_t totalLen = head.length() + fb->len + tail.length();

  client.printf("POST %s HTTP/1.1\r\n", FACE_SERVICE_PATH);
  client.printf("Host: %s\r\n", FACE_SERVICE_HOST);
  client.println("Connection: close");
  client.printf("Content-Type: multipart/form-data; boundary=%s\r\n", boundary.c_str());
  client.printf("Content-Length: %u\r\n\r\n", totalLen);

  client.print(head);
  // Kirim data gambar bertahap (hindari pemakaian RAM besar)
  const size_t CHUNK = 1024;
  for (size_t i = 0; i < fb->len; i += CHUNK) {
    size_t n = (i + CHUNK < fb->len) ? CHUNK : (fb->len - i);
    client.write(fb->buf + i, n);
  }
  client.print(tail);

  // Baca respons (timeout 10 dtk)
  String resp = "";
  unsigned long t0 = millis();
  while (client.connected() && millis() - t0 < 10000) {
    while (client.available()) {
      resp += (char) client.read();
      t0 = millis();
    }
  }
  client.stop();

  // Ambil body saja (setelah baris kosong header)
  int idx = resp.indexOf("\r\n\r\n");
  return (idx >= 0) ? resp.substring(idx + 4) : resp;
}

// ---------------------------------------------------------------------
// Proses 1 percobaan akses
// ---------------------------------------------------------------------
void doVerify() {
  Serial.println("\n=== Tombol ditekan: mengambil foto ===");
  camera_fb_t *fb = esp_camera_fb_get();
  if (!fb) {
    Serial.println("Gagal mengambil frame kamera");
    blink(3, 80, 80);
    return;
  }
  Serial.printf("Frame: %u bytes\n", fb->len);

  String body = sendVerifyDoor(fb);
  esp_camera_fb_return(fb);

  if (body.length() == 0) {
    Serial.println("Tidak ada respons dari Face Service");
    blink(3, 80, 80);
    return;
  }
  Serial.print("Respons: ");
  Serial.println(body);

  bool granted = body.indexOf("\"granted\"") >= 0;
  if (granted) {
    Serial.println(">>> AKSES DIIZINKAN (granted)");
    blink(1, 600, 0);
  } else {
    Serial.println(">>> AKSES DITOLAK (denied)");
    blink(3, 100, 100);
  }
}

// ---------------------------------------------------------------------
void setup() {
  Serial.begin(115200);
  delay(300);
  Serial.println("\nESP32-CAM PINTU - Bantaran Kost");

  pinMode(BUTTON_PIN, INPUT_PULLUP);
  pinMode(FLASH_LED_PIN, OUTPUT);
  digitalWrite(FLASH_LED_PIN, LOW);

  if (!initCamera()) {
    Serial.println("Berhenti: kamera gagal.");
    while (true) { delay(1000); }
  }
  Serial.println("Kamera siap.");

  Serial.print("Menyambungkan WiFi");
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  while (WiFi.status() != WL_CONNECTED) {
    delay(500);
    Serial.print(".");
  }
  Serial.println();
  Serial.print("ESP32-CAM PINTU siap. IP: ");
  Serial.println(WiFi.localIP());
  Serial.printf("Target: http://%s:%d%s (kamar_id=%d)\n",
                FACE_SERVICE_HOST, FACE_SERVICE_PORT, FACE_SERVICE_PATH, KAMAR_ID);
  Serial.println("Tekan tombol (GPIO13) untuk verifikasi.");
}

void loop() {
  static bool prev = HIGH;
  bool now = digitalRead(BUTTON_PIN);
  // Deteksi tekan (HIGH -> LOW) dengan debounce sederhana
  if (prev == HIGH && now == LOW) {
    delay(40);
    if (digitalRead(BUTTON_PIN) == LOW) {
      doVerify();
      // tunggu tombol dilepas
      while (digitalRead(BUTTON_PIN) == LOW) { delay(10); }
    }
  }
  prev = now;
  delay(10);
}
