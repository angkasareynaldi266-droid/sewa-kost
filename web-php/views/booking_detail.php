<?php
/** @var array $booking */
/** @var array|null $profil */
$st = $booking['status'];
?>
<a class="back-link" href="index.php?r=pesanan">&larr; Pesanan Saya</a>

<section class="card">
    <div class="detail-head">
        <div>
            <h1>Booking #<?= (int) $booking['id'] ?></h1>
            <p class="muted">Dibuat pada <?= e(date('d-m-Y H:i', strtotime((string) $booking['created_at']))) ?></p>
        </div>
        <span class="badge <?= e(booking_status_class($st)) ?>"><?= e(booking_status_label($st)) ?></span>
    </div>

    <div class="grid-2">
        <div>
            <h3>Kamar</h3>
            <div class="summary">
                <div class="summary__row"><span>Nomor</span><strong><?= e($booking['nomor_kamar']) ?></strong></div>
                <div class="summary__row"><span>Lantai</span><strong><?= e($booking['lantai']) ?></strong></div>
                <div class="summary__row"><span>Tanggal Masuk</span><strong><?= e(tanggal_id($booking['tanggal_masuk'])) ?></strong></div>
                <div class="summary__row"><span>Total / bulan</span><strong><?= rupiah($booking['harga_bulanan']) ?></strong></div>
            </div>
        </div>
        <?php if ($profil): ?>
        <div>
            <h3>Data Penyewa</h3>
            <div class="summary">
                <div class="summary__row"><span>NIK</span><strong><?= e($profil['nik']) ?></strong></div>
                <div class="summary__row"><span>Tanggal Lahir</span><strong><?= e(tanggal_id($profil['tanggal_lahir'])) ?></strong></div>
                <div class="summary__row"><span>Asal</span><strong><?= e($profil['asal']) ?></strong></div>
                <div class="summary__row"><span>Status</span><strong><?= e(ucfirst((string) $profil['status'])) ?></strong></div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <?php if ($st === 'menunggu_pembayaran'): ?>
        <div class="cta-row">
            <a class="btn btn--primary btn--lg" href="index.php?r=pembayaran&booking_id=<?= (int) $booking['id'] ?>">
                Lanjut ke Pembayaran
            </a>
            <span class="muted">Pembayaran simulasi (transfer / e-wallet / QRIS).</span>
        </div>
    <?php elseif (in_array($st, ['menunggu_checkin', 'aktif', 'selesai'], true)): ?>
        <div class="cta-row">
            <a class="btn btn--primary" href="index.php?r=bukti&booking_id=<?= (int) $booking['id'] ?>">
                Lihat Bukti Pembayaran
            </a>
        </div>
    <?php endif; ?>

    <?php if (!in_array($st, ['selesai', 'batal'], true)): ?>
        <?php $jmlWajah = Booking::countReferensi((int) $booking['id']); ?>
        <div class="reg-wajah-box">
            <div>
                <h3>Registrasi Wajah</h3>
                <p class="muted">
                    <?php if ($jmlWajah > 0): ?>
                        <?= (int) $jmlWajah ?> foto referensi terdaftar.
                    <?php else: ?>
                        Belum ada foto wajah. Wajib untuk check-in &amp; akses pintu.
                    <?php endif; ?>
                </p>
            </div>
            <a class="btn <?= $jmlWajah > 0 ? '' : 'btn--primary' ?>"
               href="index.php?r=registrasi_wajah&booking_id=<?= (int) $booking['id'] ?>">
                <?= $jmlWajah > 0 ? 'Ulangi Registrasi' : 'Registrasi Wajah' ?>
            </a>
        </div>
    <?php endif; ?>
</section>
