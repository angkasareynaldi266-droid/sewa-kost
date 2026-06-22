<?php
declare(strict_types=1);

/**
 * Bootstrap aplikasi: load .env, timezone, session, dan kelas inti.
 * Di-require oleh public/index.php (front controller).
 */

require __DIR__ . '/env.php';

// .env berada di root repo (C:\SEWA KOST\.env)
load_env(dirname(__DIR__, 2) . '/.env');

date_default_timezone_set((string) env('APP_TIMEZONE', 'Asia/Jakarta'));

define('APP_ENV', (string) env('APP_ENV', 'development'));
define('FACE_THRESHOLD', (float) env('FACE_THRESHOLD', '0.6'));

// Tampilkan error saat development saja
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Kelas & helper inti
require dirname(__DIR__) . '/src/helpers.php';
require dirname(__DIR__) . '/src/Database.php';
require dirname(__DIR__) . '/src/Auth.php';
require dirname(__DIR__) . '/src/Kamar.php';
require dirname(__DIR__) . '/src/Booking.php';
require dirname(__DIR__) . '/src/Pembayaran.php';
require dirname(__DIR__) . '/src/FaceService.php';
