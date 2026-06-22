<?php
/** @var array $booking */
/** @var string $kode */
?>
<a class="back-link" href="index.php?r=booking_detail&id=<?= (int) $booking['id'] ?>">&larr; Kembali ke detail booking</a>

<section class="card grid-2">
    <div>
        <h1>Pembayaran</h1>
        <p class="muted">Pilih metode pembayaran lalu konfirmasi. <strong>(Simulasi &mdash; tidak ada transaksi nyata.)</strong></p>

        <form method="post" action="index.php?r=pembayaran&booking_id=<?= (int) $booking['id'] ?>" class="form" id="formBayar">
            <?= csrf_field() ?>

            <div class="metode-list">
                <label class="metode">
                    <input type="radio" name="metode" value="transfer" required>
                    <span><strong>Transfer Bank</strong><small>Transfer manual ke rekening kos</small></span>
                </label>
                <label class="metode">
                    <input type="radio" name="metode" value="ewallet">
                    <span><strong>E-Wallet</strong><small>OVO / GoPay / DANA</small></span>
                </label>
                <label class="metode">
                    <input type="radio" name="metode" value="qris">
                    <span><strong>QRIS</strong><small>Scan kode QR</small></span>
                </label>
            </div>

            <!-- Instruksi dummy per metode -->
            <div class="instruksi" data-metode="transfer" hidden>
                <p>Transfer ke <strong>Bank BANTARAN 1234-5678-90</strong> a.n. Bantaran Kost.</p>
            </div>
            <div class="instruksi" data-metode="ewallet" hidden>
                <p>Kirim ke nomor e-wallet <strong>0812-3456-7890</strong> a.n. Bantaran Kost.</p>
            </div>
            <div class="instruksi" data-metode="qris" hidden>
                <div class="qris-box">QR<br>CODE<br><small>(simulasi)</small></div>
                <p>Scan kode QR di atas menggunakan aplikasi pembayaran Anda.</p>
            </div>

            <button type="submit" class="btn btn--primary btn--block btn--lg">Bayar Sekarang (Simulasi)</button>
        </form>
    </div>

    <aside>
        <h2>Tagihan</h2>
        <div class="summary">
            <div class="summary__row"><span>Kode Booking</span><strong><?= e($kode) ?></strong></div>
            <div class="summary__row"><span>Kamar</span><strong><?= e($booking['nomor_kamar']) ?> (Lt <?= e($booking['lantai']) ?>)</strong></div>
            <div class="summary__row"><span>Tanggal Masuk</span><strong><?= e(tanggal_id($booking['tanggal_masuk'])) ?></strong></div>
            <div class="summary__row"><span>Sewa</span><strong>1 bulan</strong></div>
            <div class="summary__row summary__total"><span>Total</span><strong><?= rupiah($booking['harga_bulanan']) ?></strong></div>
        </div>
    </aside>
</section>

<script src="assets/js/pembayaran.js"></script>
