<?php if ($page === 'beranda'): ?>
    <div class="wrap hero-shell">
        <section class="hero">
            <img src="assets/surabaya-hotel.jpg" alt="" fetchpriority="high">
            <div class="hero-copy">
                <div class="eyebrow"><?= icon('pin') ?> Indonesia</div>
                <h1><?= e('Temukan tempat') ?> <em><?= e('untuk singgah.') ?></em></h1>
                <p><?= e('Pilih kota tujuanmu, bandingkan tipe kamar, dan bayar saat tiba di hotel.') ?></p>
                <a class="btn hero-action" href="<?= h(destinationUrl()) ?>"><?= e('Jelajahi Destinasi') ?></a>
            </div>
        </section>
    </div>
    <div class="wrap home-sections">
        <?php if ($recentHotels): ?>
            <section aria-labelledby="recent-hotels">
                <h2 id="recent-hotels"><?= e('Terakhir kamu lihat') ?></h2>
                <div class="grid"><?php foreach ($recentHotels as $hotel) { hotelCard($hotel); } ?></div>
            </section>
        <?php endif; ?>
        <?php if ($featured): ?>
            <section aria-labelledby="featured-hotels">
                <div class="section-heading">
                    <h2 id="featured-hotels"><?= e('Rekomendasi hotel') ?></h2>
                    <a class="underlink" href="<?= h(destinationUrl()) ?>"><?= e('Jelajahi Destinasi') ?></a>
                </div>
                <div class="grid"><?php foreach ($featured as $hotel) { hotelCard($hotel); } ?></div>
            </section>
        <?php endif; ?>
        <section class="home-offer" aria-labelledby="home-offer">
            <div>
                <p class="eyebrow"><?= e('Penawaran menginap') ?></p>
                <h2 id="home-offer"><?= e('Hemat Rp100.000 untuk 3 malam atau lebih') ?></h2>
                <p><?= e('Pilih MALAM3 saat memeriksa ringkasan pesanan.') ?></p>
            </div>
            <a class="btn outline" href="<?= h(destinationUrl()) ?>"><?= e('Pilih destinasi') ?></a>
        </section>
        <section aria-labelledby="home-islands">
            <h2 id="home-islands"><?= e('Jelajahi per pulau') ?></h2>
            <div class="home-islands">
                <?php foreach ($islands as $island): ?>
                    <a class="card" href="<?= h(destinationUrl(['pulau' => $island['id']])) ?>" data-reveal>
                        <div class="home-island-art"><?php destinationLandscape($island['palette'], $island['name']); ?></div>
                        <h3><?= h($island['name']) ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    </div>
    <section class="home-guide" aria-labelledby="guide-title"><div class="wrap">
        <h2 id="guide-title"><?= e('Cara memesan kamar') ?></h2>
        <div class="guide-items">
            <div><?= icon('pin') ?><h3><?= e('Pilih kota') ?></h3><p class="small muted"><?= e('Jelajahi pulau dan provinsi, lalu cari kamar sesuai tanggal menginapmu.') ?></p></div>
            <div><?= icon('bed') ?><h3><?= e('Pilih tipe kamar') ?></h3><p class="small muted"><?= e('Pilih kamar, masuk, lalu periksa kembali rincian pesanan.') ?></p></div>
            <div><?= icon('card') ?><h3><?= e('Bayar di hotel') ?></h3><p class="small muted"><?= e('Tunjukkan kode reservasi saat check-in.') ?></p></div>
        </div>
    </div></section>
<?php elseif ($page === 'hotel'): ?>
    <section class="wrap page">
        <a class="crumb" href="<?= h(destinationUrl($cityDestination)) ?>"><?= icon('back') ?>
            <?= isset($cityDestination['provinsi']) ? e('Kembali ke %s', $cityDestination['provinsi']) : e('Kembali ke Destinasi') ?>
        </a>
        <div class="intro"><h1><?= e('Hotel di %s', $city) ?></h1></div>
        <?php searchForm('hotel', $city, $stay, $searchError, '', $stars); ?>
        <div class="results-toolbar">
            <?php $availableHotels = count(array_filter($hotels, static fn ($hotel) => ($hotel['available'] ?? 0) > 0)); ?>
            <p class="muted"><?= $searchError ? e('Periksa tanggal untuk melihat ketersediaan.') :
                h(quantity($availableHotels, 'hotel memiliki kamar tersedia', 'hotel with available rooms', 'hotels with available rooms')) ?></p>
            <form class="filter" method="get">
                <input type="hidden" name="page" value="hotel">
                <input type="hidden" name="city" value="<?= h($city) ?>">
                <?php foreach ($stay as $name => $value): ?><input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"><?php endforeach; ?>
                <label for="star-filter"><?= e('Bintang hotel') ?></label>
                <select id="star-filter" name="stars"><option value=""><?= e('Semua') ?></option>
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <option value="<?= $star ?>"<?= $stars === (string) $star ? ' selected' : '' ?>><?= h(quantity($star, 'bintang', 'star', 'stars')) ?></option>
                    <?php endfor; ?>
                </select><button class="btn outline" type="submit"><?= e('Terapkan') ?></button>
            </form>
        </div>
        <?php if ($hotels): ?>
            <div class="grid"><?php foreach ($hotels as $hotel) { hotelCard($hotel, $searchError ? null : $stay); } ?></div>
        <?php else: ?>
            <div class="empty"><h2><?= e('Belum ada hotel yang cocok') ?></h2>
                <?php if ($stars !== ''): ?>
                    <p class="muted"><?= e('Coba tampilkan hotel dari semua kategori bintang.') ?></p>
                    <a class="btn outline" href="<?= h(url('hotel', ['city' => $city] + $stay)) ?>"><?= e('Tampilkan semua') ?></a>
                <?php else: ?>
                    <p class="muted"><?= e('Pilih kota lain dari halaman Destinasi.') ?></p>
                    <a class="btn outline" href="<?= h(destinationUrl()) ?>"><?= e('Pilih destinasi') ?></a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
<?php elseif ($page === 'detail'): ?>
    <section class="wrap page">
        <a class="crumb" href="<?= h(url('hotel', ['city' => $hotel['city']] + $stay)) ?>"><?= e('Kembali ke daftar hotel') ?></a>
        <div class="intro"><h1><?= h($hotel['name']) ?></h1>
            <p class="eyebrow"><?= icon('pin') ?> <?= e($hotel['area']) ?>, <?= h($hotel['city']) ?>
                <span class="stars" aria-label="<?= e('Hotel bintang %d', $hotel['stars']) ?>">★ <?= h($hotel['stars']) ?></span>
            </p>
        </div>
        <div class="detail-layout">
            <div>
                <div class="gallery-frame"><?php photo($gallery === 1 ? (int) $hotel['photo'] : ((int) $hotel['photo'] + 1) % 4, $gallery === 2 && $hotel['slug'] === 'pt'); ?></div>
                <div class="gallery-controls">
                    <a class="btn outline" href="<?= h(url('detail', ['id' => $hotel['slug'], 'foto' => $gallery === 1 ? 2 : 1] + $stay)) ?>">
                        <?= e($gallery === 1 ? 'Foto berikutnya' : 'Foto sebelumnya') ?>
                    </a>
                    <span class="small muted"><?= e('%d dari 2', $gallery) ?></span>
                </div>
                <p class="muted"><?= h(hotelDescription($hotel)) ?></p>
                <ul class="amenities" aria-label="<?= e('Fasilitas hotel') ?>">
                    <?php foreach (json_decode($hotel['amenities'], true) ?? [] as $item): ?><li><?= e($item) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <section class="panel" aria-labelledby="rooms-title">
                <h2 id="rooms-title"><?= e('Pilih tipe kamar') ?></h2>
                <?php searchForm('detail', $hotel['city'], $stay, $searchError, $hotel['slug']); ?>
                <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
                <ul class="room-list">
                    <?php foreach ($hotel['rooms'] as $room): ?>
                        <?php
                        $available = ($room['free'] ?? 0) > 0;
                        $roomStatus = match (true) {
                            $searchError !== null => t('Periksa tanggal menginap'),
                            (int) $stay['guests'] > $room['capacity'] => t('Kapasitas kurang'),
                            $available => quantity($room['free'], 'kamar tersedia', 'room available', 'rooms available'),
                            default => t('Kamar habis'),
                        };
                        ?>
                        <li class="room">
                            <div><h3><?= e($room['name']) ?></h3><p class="muted small"><?= e('Maks. %s', quantity($room['capacity'], 'tamu', 'guest', 'guests')) ?></p>
                                <span class="tag<?= $available ? '' : ' cancelled' ?>"><?= h($roomStatus) ?></span>
                            </div>
                            <div class="room-rate"><strong><?= rupiah($room['nightly_rate']) ?></strong> <span class="small muted"><?= e('/ malam') ?></span></div>
                            <form method="post" action="<?= h(url('detail', ['id' => $hotel['slug']])) ?>">
                                <?= csrfField() ?>
                                <?php foreach ($stay as $name => $value): ?><input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"><?php endforeach; ?>
                                <input type="hidden" name="room_type_id" value="<?= h($room['id']) ?>">
                                <button class="btn" type="submit" aria-label="<?= e('Pesan %s', t($room['name'])) ?>"<?= $available ? '' : ' disabled' ?>><?= e('Pesan') ?></button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        </div>
    </section>
<?php else: ?>
    <?php require __DIR__ . '/destinations.php'; ?>
<?php endif; ?>
