<?php
/** @var array $bookings */
?>
<section class="card">
    <h1>Pesanan Saya</h1>

    <?php if (!$bookings): ?>
        <p class="muted">Belum ada pesanan. Silakan pilih kamar di
            <a href="index.php?r=home">denah kamar</a>.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr><th>#</th><th>Kamar</th><th>Tgl Masuk</th><th>Total/bln</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                    <tr>
                        <td><?= (int) $b['id'] ?></td>
                        <td>Kamar <?= e($b['nomor_kamar']) ?> (Lt <?= e($b['lantai']) ?>)</td>
                        <td><?= e(tanggal_id($b['tanggal_masuk'])) ?></td>
                        <td><?= rupiah($b['harga_bulanan']) ?></td>
                        <td><span class="badge <?= e(booking_status_class($b['status'])) ?>"><?= e(booking_status_label($b['status'])) ?></span></td>
                        <td><a href="index.php?r=booking_detail&id=<?= (int) $b['id'] ?>">Detail</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
