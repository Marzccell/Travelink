<?php
$adminPage = in_array($page, ['admin', 'reservasi'], true);
?>
<!doctype html>
<html lang="<?= h(preference('lang')) ?>" data-theme="<?= h(preference('theme')) ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e('Jelajahi destinasi Indonesia dan coba reservasi hotel melalui Travelink.') ?>">
    <meta name="theme-color" content="#163b32">
    <style>
        /* Opt in before Chrome begins loading external stylesheets for navigation. */
        @media (prefers-reduced-motion: no-preference) {
            @view-transition { navigation: auto; }
        }
    </style>
    <title>Travelink — <?= e($titles[$page]) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;500;600;700&family=Newsreader:opsz,wght@6..72,400;6..72,500;6..72,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
    <script src="motion.js" defer></script>
</head>
<body>
    <a class="skip" href="#content"><?= e('Lewati ke konten') ?></a>
    <header class="site-header"><div class="wrap header-inner">
        <?php brand($adminPage ? 'admin' : 'beranda'); ?>
        <nav class="nav" aria-label="<?= e($adminPage ? 'Navigasi admin' : 'Navigasi utama') ?>">
            <?php if ($adminPage): ?>
                <?php navLink('admin', 'Reservasi', true); navLink('beranda', 'Lihat situs', false); ?>
            <?php else: ?>
                <?php
                navLink('beranda', 'Beranda', $page === 'beranda');
                navLink('destinasi', 'Destinasi', in_array($page, ['destinasi', 'hotel', 'detail', 'ringkasan'], true));
                if (($user['role'] ?? null) === 'admin') {
                    navLink('admin', 'Dashboard Admin', false);
                } else {
                    navLink('pesanan', 'Pesanan Saya', in_array($page, ['pesanan', 'pesanan-detail', 'konfirmasi'], true), 'ticket');
                }
                ?>
            <?php endif; ?>
        </nav>
        <div class="account">
            <div class="display-controls" role="group" aria-label="<?= e('Bahasa dan tampilan') ?>">
                <?php
                $nextLanguage = preference('lang') === 'en' ? 'id' : 'en';
                $languageLabel = $nextLanguage === 'en' ? 'English' : 'Bahasa Indonesia';
                $dark = preference('theme') === 'dark';
                $themeLabel = $dark ? 'Mode terang' : 'Mode gelap';
                ?>
                <a class="display-control" href="<?= h(preferenceUrl($page, 'lang', $nextLanguage)) ?>" aria-label="<?= h($languageLabel) ?>" title="<?= h($languageLabel) ?>"><?= h(strtoupper($nextLanguage)) ?></a>
                <a class="display-control" href="<?= h(preferenceUrl($page, 'theme', $dark ? 'light' : 'dark')) ?>" aria-label="<?= e($themeLabel) ?>" title="<?= e($themeLabel) ?>"><?= icon($dark ? 'sun' : 'moon') ?></a>
            </div>
            <?php if ($user): ?>
                <span class="account-name"><?= h($user['name']) ?></span>
                <form method="post" action="<?= h(url('keluar')) ?>">
                    <?= csrfField() ?><button class="btn outline" type="submit"><?= e('Keluar') ?></button>
                </form>
            <?php else: ?>
                <a class="btn" href="<?= h(url('masuk')) ?>"><?= e('Masuk') ?></a>
            <?php endif; ?>
        </div>
    </div></header>
    <main id="content" tabindex="-1">
        <?php
        if ($page === 'error') {
            ?>
            <section class="wrap narrow page"><div class="empty">
                <h1><?= e($message ?? 'Halaman tidak tersedia.') ?></h1>
                <a class="btn" href="<?= h(url('beranda')) ?>"><?= e('Kembali ke beranda') ?></a>
            </div></section>
            <?php
        } elseif (in_array($page, ['beranda', 'hotel', 'detail', 'destinasi'], true)) {
            require __DIR__ . '/catalog.php';
        } elseif (in_array($page, ['masuk', 'daftar', 'ringkasan', 'pesanan', 'pesanan-detail', 'konfirmasi'], true)) {
            require __DIR__ . '/customer.php';
        } else {
            require __DIR__ . '/admin.php';
        }
        ?>
    </main>
    <footer class="site-footer"><div class="wrap footer-inner">
        <?php brand(); ?>
        <p class="small muted"><?= e('Prototipe reservasi hotel · Proyek UAS Teknologi Web') ?></p>
    </div></footer>
</body>
</html>
