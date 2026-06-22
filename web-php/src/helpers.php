<?php
declare(strict_types=1);

/** Escape output HTML (cegah XSS). */
function e(mixed $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** Redirect ke route internal lalu hentikan eksekusi. */
function redirect(string $route): void
{
    header('Location: index.php?r=' . $route);
    exit;
}

/** Format angka ke Rupiah. */
function rupiah(int|string $n): string
{
    return 'Rp' . number_format((int) $n, 0, ',', '.');
}

/** Flash message (1x tampil). */
function set_flash(string $type, string $msg): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $msg];
}

function get_flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

/** Nilai input lama (untuk isi ulang form setelah error). */
function old(string $key): string
{
    return e($_SESSION['_old'][$key] ?? '');
}

function set_old(array $data): void
{
    $_SESSION['_old'] = $data;
}

function clear_old(): void
{
    unset($_SESSION['_old']);
}

/** CSRF token sederhana untuk form POST. */
function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): bool
{
    return isset($_POST['_csrf'])
        && is_string($_POST['_csrf'])
        && hash_equals($_SESSION['_csrf'] ?? '', $_POST['_csrf']);
}

/** Render sebuah view dibungkus layout header/footer. */
function view(string $name, array $data = []): void
{
    $pageTitle = $data['pageTitle'] ?? 'Bantaran Kost';
    extract($data, EXTR_SKIP);
    $viewFile = dirname(__DIR__) . '/views/' . $name . '.php';

    require dirname(__DIR__) . '/views/layout/header.php';
    require $viewFile;
    require dirname(__DIR__) . '/views/layout/footer.php';
}

/** Warna status kamar untuk denah. */
function status_class(string $status): string
{
    return match ($status) {
        'free'   => 'kamar--free',
        'booked' => 'kamar--booked',
        'full'   => 'kamar--full',
        default  => '',
    };
}

function status_label(string $status): string
{
    return match ($status) {
        'free'   => 'Tersedia',
        'booked' => 'Dipesan',
        'full'   => 'Terisi',
        default  => $status,
    };
}

/** Label & warna status booking. */
function booking_status_label(string $s): string
{
    return match ($s) {
        'menunggu_pembayaran' => 'Menunggu Pembayaran',
        'menunggu_checkin'    => 'Menunggu Check-in',
        'aktif'               => 'Aktif',
        'selesai'             => 'Selesai',
        'batal'               => 'Batal',
        default               => $s,
    };
}

function booking_status_class(string $s): string
{
    return match ($s) {
        'menunggu_pembayaran' => 'badge--warn',
        'menunggu_checkin'    => 'badge--info',
        'aktif'               => 'badge--ok',
        'selesai'             => 'badge--muted',
        'batal'               => 'badge--danger',
        default               => 'badge--muted',
    };
}

/** Validasi tanggal format Y-m-d; return true bila valid. */
function valid_date(string $value): bool
{
    $d = DateTime::createFromFormat('Y-m-d', $value);
    return $d !== false && $d->format('Y-m-d') === $value;
}

/** Format tanggal Y-m-d ke "d M Y" lokal sederhana. */
function tanggal_id(?string $value): string
{
    if (!$value || !valid_date(substr($value, 0, 10))) {
        return '-';
    }
    $bulan = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',
              7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];
    $t = new DateTime(substr($value, 0, 10));
    return $t->format('j') . ' ' . $bulan[(int) $t->format('n')] . ' ' . $t->format('Y');
}
