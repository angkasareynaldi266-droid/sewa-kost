<?php
/** @var array $booking */
/** @var int $sudahTerdaftar  Jumlah referensi yang sudah ada */
?>
<a class="back-link" href="index.php?r=booking_detail&id=<?= (int) $booking['id'] ?>">&larr; Kembali ke detail booking</a>

<section class="card">
    <h1>Registrasi Wajah</h1>
    <p class="muted">Ambil <strong>5 foto</strong> wajah sesuai panduan. Foto digunakan untuk
        verifikasi check-in dan membuka pintu kamar. Pastikan wajah jelas & pencahayaan cukup.</p>

    <?php if ($sudahTerdaftar > 0): ?>
        <div class="alert alert--info">Sudah ada <?= (int) $sudahTerdaftar ?> foto referensi terdaftar.
            Anda boleh mengulang; foto baru akan ditambahkan.</div>
    <?php endif; ?>

    <div class="reg-grid"
         data-booking="<?= (int) $booking['id'] ?>"
         data-csrf="<?= e(csrf_token()) ?>">

        <div class="reg-cam">
            <video id="reg-video" autoplay playsinline muted></video>
            <canvas id="reg-canvas" hidden></canvas>
            <div id="reg-cam-msg" class="reg-cam__msg">Kamera belum aktif</div>
        </div>

        <div class="reg-panel">
            <div class="reg-step">
                <span class="reg-step__count" id="reg-progress">0 / 5</span>
                <h3 id="reg-pose-label">Siapkan kamera</h3>
                <p class="muted" id="reg-pose-hint">Klik "Aktifkan Kamera" untuk mulai.</p>
            </div>

            <div id="reg-status" class="reg-status"></div>

            <div class="reg-actions">
                <button type="button" class="btn btn--primary" id="reg-start">Aktifkan Kamera</button>
                <button type="button" class="btn btn--primary" id="reg-capture" hidden>Ambil Foto</button>
                <button type="button" class="btn" id="reg-retake" hidden>Ulangi Foto</button>
            </div>

            <ol class="reg-thumbs" id="reg-thumbs"></ol>

            <div id="reg-done" class="reg-done" hidden>
                <div class="alert alert--success">Registrasi wajah selesai! 5 foto tersimpan.</div>
                <a class="btn btn--primary" href="index.php?r=booking_detail&id=<?= (int) $booking['id'] ?>">Selesai</a>
            </div>
        </div>
    </div>
</section>

<script src="assets/js/registrasi-wajah.js"></script>
