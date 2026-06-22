<?php
declare(strict_types=1);

/** Akses data kamar. */
final class Kamar
{
    /** Semua kamar, diurutkan per lantai lalu nomor. */
    public static function all(): array
    {
        $stmt = Database::conn()->query(
            'SELECT * FROM kamar ORDER BY lantai ASC, nomor_kamar ASC'
        );
        return $stmt->fetchAll();
    }

    /** Kamar dikelompokkan berdasarkan lantai: [lantai => [kamar, ...]]. */
    public static function groupedByLantai(): array
    {
        $grouped = [];
        foreach (self::all() as $k) {
            $grouped[(int) $k['lantai']][] = $k;
        }
        return $grouped;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::conn()->prepare('SELECT * FROM kamar WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $k = $stmt->fetch();
        return $k ?: null;
    }

    /**
     * Data dashboard: tiap kamar beserta penghuni saat ini
     * (booking menunggu_checkin / aktif), dikelompokkan per lantai.
     */
    public static function dashboardData(): array
    {
        $sql = "SELECT k.id, k.nomor_kamar, k.lantai, k.harga_bulanan, k.status, k.foto_path,
                       b.id AS booking_id, b.status AS booking_status, b.tanggal_masuk,
                       u.id AS user_id, u.nama AS penyewa_nama, p.nik, p.status AS penyewa_status
                FROM kamar k
                LEFT JOIN booking b
                       ON b.kamar_id = k.id AND b.status IN ('menunggu_checkin','aktif')
                LEFT JOIN users u ON u.id = b.user_id
                LEFT JOIN penyewa_profil p ON p.user_id = b.user_id
                ORDER BY k.lantai ASC, k.nomor_kamar ASC";
        $rows = Database::conn()->query($sql)->fetchAll();

        $grouped = [];
        foreach ($rows as $r) {
            $grouped[(int) $r['lantai']][] = $r;
        }
        return $grouped;
    }
}
