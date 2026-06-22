<?php
/** @var array $kamar */
/** @var array $user */
/** @var array|null $profil */

// Prefill: nilai lama (setelah error) > profil tersimpan > akun
function pref(string $key, ?array $profil, string $fallback = ''): string
{
    if (isset($_SESSION['_old'][$key])) {
        return e($_SESSION['_old'][$key]);
    }
    if ($profil && isset($profil[$key]) && $profil[$key] !== null) {
        return e($profil[$key]);
    }
    return e($fallback);
}
$namaVal = pref('nama', null, $user['nama']);
$selStatus = $_SESSION['_old']['status'] ?? ($profil['status'] ?? '');
?>
<a class="back-link" href="index.php?r=kamar&id=<?= (int) $kamar['id'] ?>">&larr; Kembali ke kamar</a>

<section class="card grid-2">
    <div>
        <h1>Form Booking</h1>
        <p class="muted">Isi data diri <strong>sesuai KTP</strong> untuk memesan kamar.</p>

        <form method="post" action="index.php?r=booking&kamar_id=<?= (int) $kamar['id'] ?>" class="form">
            <?= csrf_field() ?>
            <label>
                Nama Lengkap (sesuai KTP)
                <input type="text" name="nama" value="<?= $namaVal ?>" required>
            </label>
            <label>
                NIK <small class="muted">(16 digit)</small>
                <input type="text" name="nik" value="<?= pref('nik', $profil) ?>"
                       inputmode="numeric" pattern="\d{16}" maxlength="16" required>
            </label>
            <label>
                Tanggal Lahir
                <input type="date" name="tanggal_lahir" value="<?= pref('tanggal_lahir', $profil) ?>" required>
            </label>
            <label>
                Asal (Kota/Daerah)
                <input type="text" name="asal" value="<?= pref('asal', $profil) ?>" required>
            </label>
            <label>
                Status
                <select name="status" required>
                    <option value="">-- pilih --</option>
                    <option value="mahasiswa" <?= $selStatus === 'mahasiswa' ? 'selected' : '' ?>>Mahasiswa</option>
                    <option value="pekerja" <?= $selStatus === 'pekerja' ? 'selected' : '' ?>>Pekerja</option>
                </select>
            </label>
            <label>
                Tanggal Masuk Kos
                <input type="date" name="tanggal_masuk" value="<?= pref('tanggal_masuk', null) ?>" required>
            </label>
            <button type="submit" class="btn btn--primary btn--block">Pesan Kamar</button>
        </form>
    </div>

    <aside>
        <h2>Ringkasan Kamar</h2>
        <div class="summary">
            <div class="summary__row"><span>Kamar</span><strong><?= e($kamar['nomor_kamar']) ?></strong></div>
            <div class="summary__row"><span>Lantai</span><strong><?= e($kamar['lantai']) ?></strong></div>
            <div class="summary__row"><span>Harga / bulan</span><strong><?= rupiah($kamar['harga_bulanan']) ?></strong></div>
            <div class="summary__row"><span>Status</span><strong><?= e(status_label($kamar['status'])) ?></strong></div>
        </div>
        <p class="muted" style="margin-top:14px">Setelah memesan, status booking menjadi
            <em>Menunggu Pembayaran</em>. Pembayaran dilakukan pada langkah berikutnya.</p>
    </aside>
</section>
