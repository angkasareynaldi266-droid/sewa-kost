<?php
declare(strict_types=1);

/**
 * Front controller (router) aplikasi web Bantaran Kost.
 * Semua request masuk lewat: index.php?r=<route>
 */

require dirname(__DIR__) . '/config/config.php';

$route  = $_GET['r'] ?? 'home';
$method = $_SERVER['REQUEST_METHOD'];

switch ($route) {

    // ---------------------------------------------------------------
    // Landing page: denah kamar berwarna sesuai status
    // ---------------------------------------------------------------
    case 'home':
        view('landing', [
            'pageTitle'      => 'Beranda',
            'kamarPerLantai' => Kamar::groupedByLantai(),
        ]);
        break;

    // ---------------------------------------------------------------
    // Detail kamar
    // ---------------------------------------------------------------
    case 'kamar':
        $id = (int) ($_GET['id'] ?? 0);
        $kamar = Kamar::find($id);
        if (!$kamar) {
            http_response_code(404);
            view('error_404', ['pageTitle' => 'Tidak ditemukan']);
            break;
        }
        view('kamar_detail', [
            'pageTitle' => 'Kamar ' . $kamar['nomor_kamar'],
            'kamar'     => $kamar,
        ]);
        break;

    // ---------------------------------------------------------------
    // Registrasi penyewa
    // ---------------------------------------------------------------
    case 'register':
        if (Auth::check()) {
            redirect('home');
        }
        if ($method === 'POST') {
            $nama  = trim((string) ($_POST['nama'] ?? ''));
            $email = trim((string) ($_POST['email'] ?? ''));
            $pass  = (string) ($_POST['password'] ?? '');
            $pass2 = (string) ($_POST['password_confirm'] ?? '');
            $errors = [];

            if (!verify_csrf()) {
                $errors[] = 'Sesi tidak valid, coba lagi.';
            }
            if ($nama === '') {
                $errors[] = 'Nama wajib diisi.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email tidak valid.';
            }
            if (strlen($pass) < 6) {
                $errors[] = 'Password minimal 6 karakter.';
            }
            if ($pass !== $pass2) {
                $errors[] = 'Konfirmasi password tidak cocok.';
            }
            if (!$errors && Auth::emailExists($email)) {
                $errors[] = 'Email sudah terdaftar.';
            }

            if ($errors) {
                set_old(['nama' => $nama, 'email' => $email]);
                foreach ($errors as $msg) {
                    set_flash('error', $msg);
                }
                redirect('register');
            }

            $userId = Auth::register($nama, $email, $pass);
            clear_old();
            Auth::attempt($email, $pass); // langsung login
            set_flash('success', 'Pendaftaran berhasil. Selamat datang, ' . $nama . '!');
            redirect('home');
        }
        view('auth/register', ['pageTitle' => 'Daftar']);
        break;

    // ---------------------------------------------------------------
    // Login
    // ---------------------------------------------------------------
    case 'login':
        if (Auth::check()) {
            redirect('home');
        }
        if ($method === 'POST') {
            $email = trim((string) ($_POST['email'] ?? ''));
            $pass  = (string) ($_POST['password'] ?? '');

            if (!verify_csrf()) {
                set_flash('error', 'Sesi tidak valid, coba lagi.');
                redirect('login');
            }
            if (Auth::attempt($email, $pass)) {
                clear_old();
                set_flash('success', 'Berhasil login.');
                // Arahkan sesuai role
                redirect(Auth::role() === 'resepsionis' ? 'dashboard' : 'home');
            }
            set_old(['email' => $email]);
            set_flash('error', 'Email atau password salah.');
            redirect('login');
        }
        view('auth/login', ['pageTitle' => 'Login']);
        break;

    // ---------------------------------------------------------------
    // Logout
    // ---------------------------------------------------------------
    case 'logout':
        if ($method === 'POST' && verify_csrf()) {
            Auth::logout();
        }
        redirect('home');
        break;

    // ---------------------------------------------------------------
    // Dashboard resepsionis (role-guarded)
    // ---------------------------------------------------------------
    case 'dashboard':
        Auth::requireRole('resepsionis');
        view('dashboard', [
            'pageTitle' => 'Dashboard',
            'dashboard' => Kamar::dashboardData(),
        ]);
        break;

    // ---------------------------------------------------------------
    // Verifikasi check-in (resepsionis): upload foto -> Face Service
    // ---------------------------------------------------------------
    case 'checkin':
        Auth::requireRole('resepsionis');
        $result = null;
        if ($method === 'POST') {
            if (!verify_csrf()) {
                set_flash('error', 'Sesi tidak valid, coba lagi.');
                redirect('checkin');
            }
            if (!isset($_FILES['foto']) || $_FILES['foto']['error'] !== UPLOAD_ERR_OK) {
                set_flash('error', 'Gagal mengunggah foto.');
                redirect('checkin');
            }
            $tmp  = $_FILES['foto']['tmp_name'];
            $size = (int) $_FILES['foto']['size'];
            $info = @getimagesize($tmp);
            if ($size <= 0 || $size > 5 * 1024 * 1024 || $info === false) {
                set_flash('error', 'File harus gambar valid (maks 5 MB).');
                redirect('checkin');
            }

            $b64 = 'data:' . $info['mime'] . ';base64,' . base64_encode((string) file_get_contents($tmp));
            $res = FaceService::verifyCheckin($b64, 'resepsionis-web');
            $data = $res['data'];

            $result = ['matched' => !empty($data['matched'])];
            if (isset($data['distance'])) {
                $result['distance'] = $data['distance'];
            }
            if (!empty($data['matched'])) {
                $result['user_id'] = $data['user_id'] ?? null;
                $stmt = Database::conn()->prepare('SELECT nama FROM users WHERE id = ?');
                $stmt->execute([$result['user_id']]);
                $result['nama'] = $stmt->fetchColumn() ?: null;
            } else {
                $result['message'] = $data['message']
                    ?? 'Wajah tidak dikenali atau tidak ada kandidat check-in.';
            }
        }
        view('checkin', [
            'pageTitle'  => 'Verifikasi Check-in',
            'candidates' => Booking::checkinCandidatesToday(),
            'result'     => $result,
        ]);
        break;

    // ---------------------------------------------------------------
    // Booking: form data diri KTP + simpan booking
    // ---------------------------------------------------------------
    case 'booking':
        Auth::requireLogin();
        if (Auth::role() !== 'penyewa') {
            set_flash('error', 'Hanya penyewa yang dapat melakukan booking.');
            redirect('home');
        }
        $kamarId = (int) ($_GET['kamar_id'] ?? 0);
        $kamar = Kamar::find($kamarId);
        if (!$kamar) {
            http_response_code(404);
            view('error_404', ['pageTitle' => 'Tidak ditemukan']);
            break;
        }
        if ($kamar['status'] !== 'free') {
            set_flash('error', 'Kamar ini sudah tidak tersedia.');
            redirect('kamar&id=' . $kamarId);
        }

        if ($method === 'POST') {
            $nama   = trim((string) ($_POST['nama'] ?? ''));
            $nik    = trim((string) ($_POST['nik'] ?? ''));
            $lahir  = trim((string) ($_POST['tanggal_lahir'] ?? ''));
            $asal   = trim((string) ($_POST['asal'] ?? ''));
            $status = trim((string) ($_POST['status'] ?? ''));
            $masuk  = trim((string) ($_POST['tanggal_masuk'] ?? ''));
            $today  = date('Y-m-d');
            $errors = [];

            if (!verify_csrf()) {
                $errors[] = 'Sesi tidak valid, coba lagi.';
            }
            if ($nama === '') {
                $errors[] = 'Nama wajib diisi.';
            }
            if (!preg_match('/^\d{16}$/', $nik)) {
                $errors[] = 'NIK harus 16 digit angka.';
            }
            if (!valid_date($lahir) || $lahir > $today) {
                $errors[] = 'Tanggal lahir tidak valid.';
            }
            if ($asal === '') {
                $errors[] = 'Asal wajib diisi.';
            }
            if (!in_array($status, ['mahasiswa', 'pekerja'], true)) {
                $errors[] = 'Status harus Mahasiswa atau Pekerja.';
            }
            if (!valid_date($masuk) || $masuk < $today) {
                $errors[] = 'Tanggal masuk minimal hari ini.';
            }

            if ($errors) {
                set_old([
                    'nama' => $nama, 'nik' => $nik, 'tanggal_lahir' => $lahir,
                    'asal' => $asal, 'status' => $status, 'tanggal_masuk' => $masuk,
                ]);
                foreach ($errors as $msg) {
                    set_flash('error', $msg);
                }
                redirect('booking&kamar_id=' . $kamarId);
            }

            try {
                $bookingId = Booking::create(
                    (int) Auth::id(),
                    $kamarId,
                    ['nama' => $nama, 'nik' => $nik, 'tanggal_lahir' => $lahir, 'asal' => $asal, 'status' => $status],
                    $masuk
                );
                clear_old();
                // Selaraskan nama di session
                $_SESSION['user']['nama'] = $nama;
                set_flash('success', 'Booking berhasil dibuat. Silakan lanjut ke pembayaran.');
                redirect('booking_detail&id=' . $bookingId);
            } catch (RuntimeException $e) {
                set_flash('error', $e->getMessage());
                redirect('home');
            }
        }

        view('booking_form', [
            'pageTitle' => 'Booking Kamar ' . $kamar['nomor_kamar'],
            'kamar'     => $kamar,
            'user'      => Auth::user(),
            'profil'    => Booking::profilForUser((int) Auth::id()),
        ]);
        break;

    // ---------------------------------------------------------------
    // Detail / bukti booking (hanya milik sendiri, atau resepsionis)
    // ---------------------------------------------------------------
    case 'booking_detail':
        Auth::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $booking = Booking::find($id);
        if (!$booking) {
            http_response_code(404);
            view('error_404', ['pageTitle' => 'Tidak ditemukan']);
            break;
        }
        if ((int) $booking['user_id'] !== (int) Auth::id() && Auth::role() !== 'resepsionis') {
            http_response_code(403);
            set_flash('error', 'Anda tidak punya akses ke booking ini.');
            redirect('pesanan');
        }
        view('booking_detail', [
            'pageTitle' => 'Booking #' . $booking['id'],
            'booking'   => $booking,
            'profil'    => Booking::profilForUser((int) $booking['user_id']),
        ]);
        break;

    // ---------------------------------------------------------------
    // Daftar pesanan milik penyewa
    // ---------------------------------------------------------------
    case 'pesanan':
        Auth::requireLogin();
        view('pesanan', [
            'pageTitle' => 'Pesanan Saya',
            'bookings'  => Booking::forUser((int) Auth::id()),
        ]);
        break;

    // ---------------------------------------------------------------
    // Pembayaran simulasi: invoice + proses bayar
    // ---------------------------------------------------------------
    case 'pembayaran':
        Auth::requireLogin();
        $bookingId = (int) ($_GET['booking_id'] ?? 0);
        $booking = Booking::find($bookingId);
        if (!$booking) {
            http_response_code(404);
            view('error_404', ['pageTitle' => 'Tidak ditemukan']);
            break;
        }
        // Hanya pemilik booking yang boleh membayar
        if ((int) $booking['user_id'] !== (int) Auth::id()) {
            http_response_code(403);
            set_flash('error', 'Anda tidak punya akses ke pembayaran ini.');
            redirect('pesanan');
        }
        // Sudah dibayar / bukan status menunggu pembayaran → arahkan ke bukti
        if ($booking['status'] !== 'menunggu_pembayaran') {
            if (Pembayaran::byBooking($bookingId)) {
                redirect('bukti&booking_id=' . $bookingId);
            }
            set_flash('info', 'Booking ini tidak dalam status menunggu pembayaran.');
            redirect('booking_detail&id=' . $bookingId);
        }

        if ($method === 'POST') {
            $metode = trim((string) ($_POST['metode'] ?? ''));
            if (!verify_csrf()) {
                set_flash('error', 'Sesi tidak valid, coba lagi.');
                redirect('pembayaran&booking_id=' . $bookingId);
            }
            if (!in_array($metode, Pembayaran::METODE, true)) {
                set_flash('error', 'Pilih metode pembayaran yang valid.');
                redirect('pembayaran&booking_id=' . $bookingId);
            }
            try {
                Pembayaran::pay($booking, $metode);
                set_flash('success', 'Pembayaran berhasil. Booking menunggu check-in.');
                redirect('bukti&booking_id=' . $bookingId);
            } catch (RuntimeException $e) {
                set_flash('error', $e->getMessage());
                redirect('booking_detail&id=' . $bookingId);
            }
        }

        view('pembayaran', [
            'pageTitle' => 'Pembayaran',
            'booking'   => $booking,
            'kode'      => Pembayaran::kode($bookingId),
        ]);
        break;

    // ---------------------------------------------------------------
    // Bukti pembayaran berhasil (pemilik atau resepsionis)
    // ---------------------------------------------------------------
    case 'bukti':
        Auth::requireLogin();
        $bookingId = (int) ($_GET['booking_id'] ?? 0);
        $booking = Booking::find($bookingId);
        if (!$booking) {
            http_response_code(404);
            view('error_404', ['pageTitle' => 'Tidak ditemukan']);
            break;
        }
        if ((int) $booking['user_id'] !== (int) Auth::id() && Auth::role() !== 'resepsionis') {
            http_response_code(403);
            set_flash('error', 'Anda tidak punya akses ke bukti ini.');
            redirect('pesanan');
        }
        $pembayaran = Pembayaran::byBooking($bookingId);
        if (!$pembayaran || $pembayaran['status'] !== 'berhasil') {
            set_flash('info', 'Belum ada pembayaran berhasil untuk booking ini.');
            redirect('booking_detail&id=' . $bookingId);
        }
        view('bukti', [
            'pageTitle'  => 'Bukti Pembayaran',
            'booking'    => $booking,
            'pembayaran' => $pembayaran,
        ]);
        break;

    // ---------------------------------------------------------------
    // Registrasi wajah online (halaman webcam)
    // ---------------------------------------------------------------
    case 'registrasi_wajah':
        Auth::requireLogin();
        if (Auth::role() !== 'penyewa') {
            set_flash('error', 'Halaman ini khusus penyewa.');
            redirect('home');
        }
        $bookingId = (int) ($_GET['booking_id'] ?? 0);
        $booking = Booking::find($bookingId);
        if (!$booking || (int) $booking['user_id'] !== (int) Auth::id()) {
            http_response_code($booking ? 403 : 404);
            view('error_404', ['pageTitle' => 'Tidak ditemukan']);
            break;
        }
        if (in_array($booking['status'], ['selesai', 'batal'], true)) {
            set_flash('info', 'Booking ini sudah tidak aktif.');
            redirect('booking_detail&id=' . $bookingId);
        }
        view('registrasi_wajah', [
            'pageTitle'      => 'Registrasi Wajah',
            'booking'        => $booking,
            'sudahTerdaftar' => Booking::countReferensi($bookingId),
        ]);
        break;

    // ---------------------------------------------------------------
    // Endpoint AJAX: terima 1 foto pose, teruskan ke Face Service (JSON)
    // ---------------------------------------------------------------
    case 'face_register':
        header('Content-Type: application/json');
        $fail = function (string $msg, int $code = 400) {
            http_response_code($code);
            echo json_encode(['success' => false, 'message' => $msg]);
            exit;
        };
        if (!Auth::check() || Auth::role() !== 'penyewa') {
            $fail('Sesi tidak valid. Silakan login ulang.', 401);
        }
        if ($method !== 'POST' || !verify_csrf()) {
            $fail('Permintaan tidak valid.', 400);
        }
        $bookingId = (int) ($_POST['booking_id'] ?? 0);
        $pose      = trim((string) ($_POST['pose'] ?? ''));
        $image     = (string) ($_POST['image_base64'] ?? '');
        $allowed   = ['depan', 'kiri', 'kanan', 'senyum', 'pencahayaan'];

        if (!in_array($pose, $allowed, true)) {
            $fail('Pose tidak dikenal.');
        }
        if ($image === '') {
            $fail('Gambar kosong.');
        }
        $booking = Booking::find($bookingId);
        if (!$booking || (int) $booking['user_id'] !== (int) Auth::id()) {
            $fail('Booking tidak ditemukan atau bukan milik Anda.', 403);
        }

        $res = FaceService::register((int) Auth::id(), $bookingId, $pose, $image);
        if ($res['ok'] && !empty($res['data']['success'])) {
            echo json_encode(['success' => true, 'message' => $res['data']['message'] ?? 'Tersimpan']);
        } else {
            $msg = $res['data']['message'] ?? 'Gagal memproses wajah.';
            http_response_code($res['status'] >= 400 ? $res['status'] : 422);
            echo json_encode(['success' => false, 'message' => $msg]);
        }
        exit;

    // ---------------------------------------------------------------
    default:
        http_response_code(404);
        view('error_404', ['pageTitle' => 'Tidak ditemukan']);
        break;
}
