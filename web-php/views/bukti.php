<?php
/** @var array $booking */
/** @var array $pembayaran */
?>
<section class="card card--narrow center bukti">
    <div class="bukti__check">&#10004;</div>
    <h1>Pembayaran Berhasil</h1>
    <p class="muted">Simpan / tunjukkan bukti ini saat check-in di resepsionis.</p>

    <div class="summary bukti__detail">
        <div class="summary__row"><span>Kode Booking</span><strong><?= e($pembayaran['kode_booking']) ?></strong></div>
        <div class="summary__row"><span>Kamar</span><strong><?= e($booking['nomor_kamar']) ?> (Lt <?= e($booking['lantai']) ?>)</strong></div>
        <div class="summary__row"><span>Metode</span><strong><?= e(Pembayaran::metodeLabel($pembayaran['metode'])) ?></strong></div>
        <div class="summary__row"><span>Jumlah</span><strong><?= rupiah($pembayaran['jumlah']) ?></strong></div>
        <div class="summary__row"><span>Waktu</span><strong><?= e(date('d-m-Y H:i', strtotime((string) $pembayaran['waktu_transaksi']))) ?></strong></div>
        <div class="summary__row"><span>Tanggal Masuk</span><strong><?= e(tanggal_id($booking['tanggal_masuk'])) ?></strong></div>
        <div class="summary__row"><span>Status Booking</span>
            <strong><span class="badge <?= e(booking_status_class($booking['status'])) ?>"><?= e(booking_status_label($booking['status'])) ?></span></strong>
        </div>
    </div>

    <div class="cta-row" style="justify-content:center">
        <a class="btn btn--primary" href="index.php?r=pesanan">Lihat Pesanan Saya</a>
        <a class="btn" href="index.php?r=home">Beranda</a>
    </div>
</section>
