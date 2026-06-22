<?php
/** @var string $pageTitle */
$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Bantaran Kost') ?> &middot; Bantaran Kost</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="topbar__inner">
        <a class="brand" href="index.php?r=home">
            <span class="brand__logo">BK</span>
            <span>Bantaran Kost</span>
        </a>
        <nav class="nav">
            <a href="index.php?r=home">Beranda</a>
            <?php if ($user): ?>
                <?php if ($user['role'] === 'resepsionis'): ?>
                    <a href="index.php?r=dashboard">Dashboard</a>
                    <a href="index.php?r=checkin">Check-in</a>
                <?php elseif ($user['role'] === 'penyewa'): ?>
                    <a href="index.php?r=pesanan">Pesanan Saya</a>
                <?php endif; ?>
                <span class="nav__user">Hai, <?= e($user['nama']) ?></span>
                <form class="nav__logout" method="post" action="index.php?r=logout">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn--ghost">Logout</button>
                </form>
            <?php else: ?>
                <a href="index.php?r=login">Login</a>
                <a class="btn btn--primary" href="index.php?r=register">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="container">
    <?php foreach (get_flashes() as $f): ?>
        <div class="alert alert--<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endforeach; ?>
