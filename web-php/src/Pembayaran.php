<?php
declare(strict_types=1);

/** Pembayaran simulasi (dummy, tanpa gateway nyata). */
final class Pembayaran
{
    public const METODE = ['transfer', 'ewallet', 'qris'];

    /** Kode tagihan deterministik & stabil per booking. */
    public static function kode(int $bookingId): string
    {
        return 'BK' . str_pad((string) $bookingId, 6, '0', STR_PAD_LEFT);
    }

    /** Pembayaran terbaru untuk sebuah booking. */
    public static function byBooking(int $bookingId): ?array
    {
        $stmt = Database::conn()->prepare(
            'SELECT * FROM pembayaran WHERE booking_id = ? ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Proses bayar simulasi secara transaksional:
     * - kunci booking & pastikan masih 'menunggu_pembayaran'
     * - simpan pembayaran status 'berhasil'
     * - ubah booking jadi 'menunggu_checkin'
     *
     * @throws RuntimeException bila status booking tidak sesuai
     */
    public static function pay(array $booking, string $metode): void
    {
        if (!in_array($metode, self::METODE, true)) {
            throw new RuntimeException('Metode pembayaran tidak valid.');
        }

        $pdo = Database::conn();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT status FROM booking WHERE id = ? FOR UPDATE');
            $stmt->execute([$booking['id']]);
            $st = $stmt->fetchColumn();

            if ($st === false) {
                throw new RuntimeException('Booking tidak ditemukan.');
            }
            if ($st !== 'menunggu_pembayaran') {
                throw new RuntimeException('Booking ini sudah diproses.');
            }

            $pdo->prepare(
                "INSERT INTO pembayaran (booking_id, metode, jumlah, status, waktu_transaksi, kode_booking)
                 VALUES (?, ?, ?, 'berhasil', NOW(), ?)"
            )->execute([
                $booking['id'],
                $metode,
                $booking['harga_bulanan'],
                self::kode((int) $booking['id']),
            ]);

            $pdo->prepare("UPDATE booking SET status = 'menunggu_checkin' WHERE id = ?")
                ->execute([$booking['id']]);

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function metodeLabel(string $m): string
    {
        return match ($m) {
            'transfer' => 'Transfer Bank',
            'ewallet'  => 'E-Wallet',
            'qris'     => 'QRIS',
            default    => $m,
        };
    }
}
