<?php
/** @var array $kamar */
$fasilitas = [];
if (!empty($kamar['fasilitas'])) {
    $decoded = json_decode((string) $kamar['fasilitas'], true);
    if (is_array($decoded)) {
        $fasilitas = $decoded;
    }
}
$bisaBooking = $kamar['status'] === 'free';
?>
<a class="back-link" href="index.php?r=home">&larr; Kembali ke denah</a>

<section class="card detail">
    <div class="detail__foto">
        <?php if (!empty($kamar['foto_path'])): ?>
            <img src="<?= e($kamar['foto_path']) ?>" alt="Foto kamar <?= e($kamar['nomor_kamar']) ?>"
                 onerror="this.style.display='none';this.parentNode.classList.add('detail__foto--empty')">
        <?php else: ?>
            <div class="detail__foto--placeholder">Tidak ada foto</div>
        <?php endif; ?>
    </div>

    <div class="detail__info">
        <span class="badge <?= e(status_class($kamar['status'])) ?>"><?= e(status_label($kamar['status'])) ?></span>
        <h1>Kamar <?= e($kamar['nomor_kamar']) ?></h1>
        <p class="muted">Lantai <?= e($kamar['lantai']) ?></p>

        <p class="harga-besar"><?= rupiah($kamar['harga_bulanan']) ?> <small>/ bulan</small></p>

        <?php if (!empty($kamar['deskripsi'])): ?>
            <p><?= e($kamar['deskripsi']) ?></p>
        <?php endif; ?>

        <?php if ($fasilitas): ?>
            <h3>Fasilitas</h3>
            <ul class="fasilitas">
                <?php foreach ($fasilitas as $f): ?>
                    <li><?= e($f) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($bisaBooking): ?>
            <a class="btn btn--primary btn--lg" href="index.php?r=booking&kamar_id=<?= (int) $kamar['id'] ?>">
                Booking Kamar Ini
            </a>
        <?php else: ?>
            <button class="btn btn--lg" disabled>Tidak tersedia</button>
        <?php endif; ?>
    </div>
</section>
