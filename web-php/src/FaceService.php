<?php
declare(strict_types=1);

/** Klien HTTP ke Face Service (Python/Flask). */
final class FaceService
{
    public static function baseUrl(): string
    {
        return rtrim((string) env('FACE_SERVICE_URL', 'http://127.0.0.1:5000'), '/');
    }

    /**
     * POST JSON ke Face Service.
     * @return array{ok:bool,status:int,data:array}
     */
    private static function post(string $path, array $payload): array
    {
        $url  = self::baseUrl() . $path;
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES);

        // Utamakan cURL; fallback ke stream context bila ekstensi curl tidak ada.
        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => $json,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Accept: application/json'],
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 30,
            ]);
            $body  = curl_exec($ch);
            $errno = curl_errno($ch);
            $err   = curl_error($ch);
            $code  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($errno !== 0) {
                return ['ok' => false, 'status' => 0,
                        'data' => ['message' => "Tidak dapat menghubungi Face Service: $err"]];
            }
        } else {
            $ctx = stream_context_create(['http' => [
                'method'        => 'POST',
                'header'        => "Content-Type: application/json\r\nAccept: application/json\r\n",
                'content'       => $json,
                'timeout'       => 30,
                'ignore_errors' => true,
            ]]);
            $body = @file_get_contents($url, false, $ctx);
            if ($body === false) {
                return ['ok' => false, 'status' => 0,
                        'data' => ['message' => 'Tidak dapat menghubungi Face Service.']];
            }
            $code = 200;
            if (isset($http_response_header[0]) &&
                preg_match('#\s(\d{3})\s#', $http_response_header[0], $m)) {
                $code = (int) $m[1];
            }
        }

        $data = json_decode((string) $body, true);
        if (!is_array($data)) {
            $data = ['message' => 'Respons Face Service tidak valid'];
        }
        return ['ok' => $code >= 200 && $code < 300, 'status' => $code, 'data' => $data];
    }

    public static function register(int $userId, ?int $bookingId, string $pose, string $imageBase64): array
    {
        return self::post('/api/face/register', [
            'user_id'      => $userId,
            'booking_id'   => $bookingId,
            'pose'         => $pose,
            'image_base64' => $imageBase64,
        ]);
    }

    public static function verifyCheckin(string $imageBase64, string $deviceId = 'resepsionis-web'): array
    {
        return self::post('/api/face/verify-checkin', [
            'image_base64' => $imageBase64,
            'device_id'    => $deviceId,
        ]);
    }
}
