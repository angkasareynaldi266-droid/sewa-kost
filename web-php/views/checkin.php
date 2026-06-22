<?php
/** @var array $candidates  Kandidat check-in hari ini */
/** @var array|null $result  Hasil verifikasi (setelah submit) */
?>
<a class="back-link" href="index.php?r=dashboard">&larr; Kembali ke dashboard</a>

<section class="card">
    <h1>Verifikasi Check-in</h1>
    <p class="muted">Cocokkan wajah penyewa dengan foto referensi. Jika cocok (jarak &le; <?= e(FACE_THRESHOLD) ?>),
        status sewa menjadi <strong>aktif</strong>.</p>

    <?php if ($result !== null): ?>
        <?php if (!empty($result['matched'])): ?>
            <div class="alert alert--success">
                <strong>Cocok!</strong> Penyewa <strong><?= e($result['nama'] ?? ('user #' . $result['user_id'])) ?></strong>
                terverifikasi (jarak <?= e($result['distance']) ?>). Sewa diaktifkan.
            </div>
        <?php else: ?>
            <div class="alert alert--error">
                <strong>Tidak cocok.</strong> <?= e($result['message'] ?? 'Wajah tidak dikenali.') ?>
                <?php if (isset($result['distance'])): ?> (jarak <?= e($result['distance']) ?>)<?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="grid-2">
        <div>
            <h3>Kandidat Check-in Hari Ini</h3>
            <?php if (!$candidates): ?>
                <p class="muted">Tidak ada penyewa yang dijadwalkan check-in hari ini.</p>
            <?php else: ?>
                <table class="table">
                    <thead><tr><th>Nama</th><th>Kamar</th><th>Foto Wajah</th></tr></thead>
                    <tbody>
                        <?php foreach ($candidates as $c): ?>
                            <tr>
                                <td><?= e($c['nama']) ?></td>
                                <td><?= e($c['nomor_kamar']) ?></td>
                                <td>
                                    <?php if ((int) $c['jml_wajah'] > 0): ?>
                                        <span class="badge badge--ok"><?= (int) $c['jml_wajah'] ?> terdaftar</span>
                                    <?php else: ?>
                                        <span class="badge badge--danger">belum ada</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div>
            <h3>Ambil / Unggah Foto</h3>
            <p class="muted">Mode pengembangan: unggah gambar wajah. (Produksi: ESP32-CAM resepsionis.)</p>
            <form method="post" action="index.php?r=checkin" enctype="multipart/form-data" class="form">
                <?= csrf_field() ?>
                <label>
                    Foto wajah penyewa
                    <input type="file" name="foto" accept="image/*" required>
                </label>
                <button type="submit" class="btn btn--primary btn--block">Verifikasi</button>
            </form>
        </div>
    </div>
</section>
