<section class="card card--narrow">
    <h1>Login</h1>
    <p class="muted">Masuk ke akun Anda.</p>

    <form method="post" action="index.php?r=login" class="form">
        <?= csrf_field() ?>
        <label>
            Email
            <input type="email" name="email" value="<?= old('email') ?>" required autofocus>
        </label>
        <label>
            Password
            <input type="password" name="password" required>
        </label>
        <button type="submit" class="btn btn--primary btn--block">Masuk</button>
    </form>

    <p class="form__alt">Belum punya akun? <a href="index.php?r=register">Daftar di sini</a></p>
</section>
