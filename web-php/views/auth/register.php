<section class="card card--narrow">
    <h1>Daftar Akun Penyewa</h1>
    <p class="muted">Buat akun untuk mulai memesan kamar.</p>

    <form method="post" action="index.php?r=register" class="form">
        <?= csrf_field() ?>
        <label>
            Nama Lengkap
            <input type="text" name="nama" value="<?= old('nama') ?>" required autofocus>
        </label>
        <label>
            Email
            <input type="email" name="email" value="<?= old('email') ?>" required>
        </label>
        <label>
            Password <small class="muted">(minimal 6 karakter)</small>
            <input type="password" name="password" minlength="6" required>
        </label>
        <label>
            Ulangi Password
            <input type="password" name="password_confirm" minlength="6" required>
        </label>
        <button type="submit" class="btn btn--primary btn--block">Daftar</button>
    </form>

    <p class="form__alt">Sudah punya akun? <a href="index.php?r=login">Login di sini</a></p>
</section>
