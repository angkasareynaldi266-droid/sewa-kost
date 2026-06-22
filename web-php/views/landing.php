<?php
/** @var array<int,array> $kamarPerLantai  Daftar kamar dikelompokkan per lantai */
?>
<section class="hero">
    <h1>Bantaran Kost</h1>
    <p>Hunian nyaman dengan akses pintu pintar berbasis pengenalan wajah.
       Pesan kamar secara online, bayar, lalu masuk cukup dengan wajah Anda.</p>
</section>

<section class="card">
    <h2>Denah Kamar</h2>
    <p class="muted">Klik kamar untuk melihat detail dan melakukan booking.</p>

    <div class="legend">
        <span class="legend__item"><i class="dot kamar--free"></i> Tersedia</span>
        <span class="legend__item"><i class="dot kamar--booked"></i> Dipesan</span>
        <span class="legend__item"><i class="dot kamar--full"></i> Terisi</span>
    </div>

    <?php foreach ($kamarPerLantai as $lantai => $daftar): ?>
        <div class="lantai">
            <h3 class="lantai__title">Lantai <?= e($lantai) ?></h3>
            <div class="denah">
                <?php foreach ($daftar as $k): ?>
                    <a class="kamar <?= e(status_class($k['status'])) ?>"
                       href="index.php?r=kamar&id=<?= (int) $k['id'] ?>">
                        <span class="kamar__no"><?= e($k['nomor_kamar']) ?></span>
                        <span class="kamar__harga"><?= rupiah($k['harga_bulanan']) ?>/bln</span>
                        <span class="kamar__status"><?= e(status_label($k['status'])) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
</section>

<section class="card grid-2">
    <div>
        <h2>Tentang Kos</h2>
        <ul class="info-list">
            <li>Sewa bulanan, harga mulai <strong>Rp800.000/bulan</strong>.</li>
            <li>Akses pintu kamar otomatis via pengenalan wajah (khusus penyewa aktif).</li>
            <li>Fasilitas umum: Wi-Fi, area parkir, dapur bersama.</li>
        </ul>
    </div>
    <div>
        <h2>Peraturan</h2>
        <ul class="info-list">
            <li>Wajib menjaga ketenangan, terutama pukul 22.00&ndash;05.00.</li>
            <li>Tamu lawan jenis tidak diperkenankan masuk kamar.</li>
            <li>Registrasi wajah wajib dilakukan saat pemesanan.</li>
            <li>Pembayaran dilakukan di muka setiap bulan.</li>
        </ul>
    </div>
</section>
