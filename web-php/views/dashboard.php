<?php
/** @var array $dashboard  Kamar+penghuni dikelompokkan per lantai */
$user = Auth::user();

/** Inisial nama untuk avatar. */
$initials = static function (?string $nama): string {
    $nama = trim((string) $nama);
    if ($nama === '') return '?';
    $parts = preg_split('/\s+/', $nama);
    $ini = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) {
        $ini .= strtoupper(substr($parts[count($parts) - 1], 0, 1));
    }
    return $ini;
};
?>
<section class="card">
    <div class="detail-head">
        <div>
            <h1>Dashboard Resepsionis</h1>
            <p class="muted">Selamat datang, <?= e($user['nama']) ?>. Monitoring kamar &amp; penghuni.</p>
        </div>
        <a class="btn btn--primary" href="index.php?r=checkin">Verifikasi Check-in</a>
    </div>

    <div class="legend">
        <span class="legend__item"><i class="dot kamar--free"></i> Tersedia</span>
        <span class="legend__item"><i class="dot kamar--booked"></i> Dipesan</span>
        <span class="legend__item"><i class="dot kamar--full"></i> Terisi</span>
    </div>

    <?php foreach ($dashboard as $lantai => $daftar): ?>
        <h3 class="lantai__title">Lantai <?= e($lantai) ?></h3>
        <div class="dash-grid">
            <?php foreach ($daftar as $k): ?>
                <div class="dash-card">
                    <div class="dash-card__head">
                        <span class="dash-card__no">Kamar <?= e($k['nomor_kamar']) ?></span>
                        <span class="badge <?= e(status_class($k['status'])) ?>"><?= e(status_label($k['status'])) ?></span>
                    </div>

                    <?php if (!empty($k['penyewa_nama'])): ?>
                        <div class="penghuni">
                            <div class="penghuni__avatar"><?= e($initials($k['penyewa_nama'])) ?></div>
                            <div class="penghuni__info">
                                <strong><?= e($k['penyewa_nama']) ?></strong>
                                <span class="muted"><?= e(ucfirst((string) $k['penyewa_status'])) ?>
                                    &middot; NIK <?= e($k['nik']) ?></span>
                                <span class="badge <?= e(booking_status_class($k['booking_status'])) ?>">
                                    <?= e(booking_status_label($k['booking_status'])) ?></span>
                                <span class="muted">Masuk: <?= e(tanggal_id($k['tanggal_masuk'])) ?></span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="penghuni penghuni--empty">Kamar kosong</div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</section>
