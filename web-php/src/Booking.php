<?php
declare(strict_types=1);

/** Akses & operasi data booking. */
final class Booking
{
    /**
     * Buat booking baru secara transaksional:
     * - kunci & cek kamar masih 'free'
     * - simpan/upsert penyewa_profil
     * - simpan booking (status menunggu_pembayaran)
     * - ubah status kamar jadi 'booked'
     *
     * @param array{nama:string,nik:string,tanggal_lahir:string,asal:string,status:string} $profil
     * @throws RuntimeException bila kamar tidak tersedia / tidak ditemukan
     */
    public static function create(int $userId, int $kamarId, array $profil, string $tanggalMasuk): int
    {
        $pdo = Database::conn();
        $pdo->beginTransaction();
        try {
            // Kunci baris kamar untuk cegah race condition
            $stmt = $pdo->prepare('SELECT status FROM kamar WHERE id = ? FOR UPDATE');
            $stmt->execute([$kamarId]);
            $status = $stmt->fetchColumn();

            if ($status === false) {
                throw new RuntimeException('Kamar tidak ditemukan.');
            }
            if ($status !== 'free') {
                throw new RuntimeException('Maaf, kamar sudah tidak tersedia.');
            }

            // Selaraskan nama akun dengan nama KTP
            $pdo->prepare('UPDATE users SET nama = ? WHERE id = ?')
                ->execute([$profil['nama'], $userId]);

            // Upsert profil penyewa
            $chk = $pdo->prepare('SELECT id FROM penyewa_profil WHERE user_id = ? LIMIT 1');
            $chk->execute([$userId]);
            $pid = $chk->fetchColumn();

            if ($pid) {
                $pdo->prepare(
                    'UPDATE penyewa_profil SET nik = ?, tanggal_lahir = ?, asal = ?, status = ? WHERE id = ?'
                )->execute([$profil['nik'], $profil['tanggal_lahir'], $profil['asal'], $profil['status'], $pid]);
            } else {
                $pdo->prepare(
                    'INSERT INTO penyewa_profil (user_id, nik, tanggal_lahir, asal, status) VALUES (?, ?, ?, ?, ?)'
                )->execute([$userId, $profil['nik'], $profil['tanggal_lahir'], $profil['asal'], $profil['status']]);
            }

            // Simpan booking
            $pdo->prepare(
                "INSERT INTO booking (user_id, kamar_id, tanggal_booking, tanggal_masuk, status)
                 VALUES (?, ?, CURDATE(), ?, 'menunggu_pembayaran')"
            )->execute([$userId, $kamarId, $tanggalMasuk]);
            $bookingId = (int) $pdo->lastInsertId();

            // Update status kamar
            $pdo->prepare("UPDATE kamar SET status = 'booked' WHERE id = ?")->execute([$kamarId]);

            $pdo->commit();
            return $bookingId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    /** Satu booking + info kamar. */
    public static function find(int $id): ?array
    {
        $stmt = Database::conn()->prepare(
            'SELECT b.*, k.nomor_kamar, k.lantai, k.harga_bulanan
             FROM booking b JOIN kamar k ON k.id = b.kamar_id
             WHERE b.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    /** Semua booking milik seorang user. */
    public static function forUser(int $userId): array
    {
        $stmt = Database::conn()->prepare(
            'SELECT b.*, k.nomor_kamar, k.lantai, k.harga_bulanan
             FROM booking b JOIN kamar k ON k.id = b.kamar_id
             WHERE b.user_id = ? ORDER BY b.created_at DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    /** Profil penyewa (untuk prefill form). */
    public static function profilForUser(int $userId): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM penyewa_profil WHERE user_id = ? LIMIT 1');
        $stmt->execute([$userId]);
        return $stmt->fetch() ?: null;
    }

    /** Kandidat check-in hari ini (menunggu_checkin, tanggal_masuk = CURDATE()). */
    public static function checkinCandidatesToday(): array
    {
        $stmt = Database::conn()->prepare(
            "SELECT b.id AS booking_id, b.kamar_id, k.nomor_kamar, b.tanggal_masuk,
                    u.id AS user_id, u.nama,
                    (SELECT COUNT(*) FROM wajah w
                      WHERE w.user_id = u.id AND w.tipe = 'referensi_online') AS jml_wajah
             FROM booking b
             JOIN kamar k ON k.id = b.kamar_id
             JOIN users u ON u.id = b.user_id
             WHERE b.status = 'menunggu_checkin' AND b.tanggal_masuk = CURDATE()
             ORDER BY b.id"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Jumlah embedding referensi_online yang sudah terdaftar untuk booking ini. */
    public static function countReferensi(int $bookingId): int
    {
        $stmt = Database::conn()->prepare(
            "SELECT COUNT(*) FROM wajah WHERE booking_id = ? AND tipe = 'referensi_online'"
        );
        $stmt->execute([$bookingId]);
        return (int) $stmt->fetchColumn();
    }
}
