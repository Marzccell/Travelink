<?php if ($page === 'beranda'): ?>
    <div class="wrap hero-shell">
        <section class="hero">
            <img src="assets/surabaya-hotel.jpg" alt="" fetchpriority="high">
            <div class="hero-copy">
                <div class="eyebrow"><?= icon('pin') ?> Surabaya, Jawa Timur</div>
                <h1>Temukan tempat <em>untuk singgah.</em></h1>
                <p>Pilih hotel di Surabaya, bandingkan tipe kamar, dan bayar saat tiba di hotel.</p>
            </div>
        </section>
        <div class="hero-search"><?php searchForm('hotel', CITY, $stay); ?></div>
    </div>
    <section class="wrap home-section" aria-labelledby="featured-title">
        <div class="section-heading">
            <div><h2 id="featured-title">Pilihan menginap di Surabaya</h2><p class="muted">Dari Tunjungan hingga kawasan Darmo.</p></div>
            <a class="underlink" href="<?= h(url('hotel')) ?>">Lihat semua hotel</a>
        </div>
        <div class="grid"><?php foreach ($hotels as $hotel) { hotelCard($hotel); } ?></div>
    </section>
    <section class="home-guide" aria-labelledby="guide-title"><div class="wrap">
        <h2 id="guide-title">Cara memesan kamar</h2>
        <div class="guide-items">
            <div><?= icon('search') ?><h3>Cari tanggal</h3><p class="small muted">Lihat tarif dan kamar yang tersedia untuk tanggal menginapmu.</p></div>
            <div><?= icon('bed') ?><h3>Pilih tipe kamar</h3><p class="small muted">Pilih kamar, masuk, lalu periksa kembali rincian pesanan.</p></div>
            <div><?= icon('card') ?><h3>Bayar di hotel</h3><p class="small muted">Tunjukkan kode reservasi saat check-in.</p></div>
        </div>
    </div></section>
<?php elseif ($page === 'hotel'): ?>
    <section class="wrap page">
        <div class="intro"><div class="eyebrow"><?= icon('pin') ?> <?= h($city) ?></div><h1>Hotel di <?= h($city) ?></h1></div>
        <?php searchForm('hotel', $city, $stay, $searchError, '', $stars); ?>
        <div class="results-toolbar">
            <p class="muted"><?= $searchError ? 'Periksa tanggal untuk melihat ketersediaan.' :
                count(array_filter($hotels, static fn ($hotel) => $hotel['available'] > 0)) . ' hotel memiliki kamar tersedia' ?></p>
            <form class="filter" method="get">
                <input type="hidden" name="page" value="hotel">
                <input type="hidden" name="city" value="<?= h($city) ?>">
                <?php foreach ($stay as $name => $value): ?><input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"><?php endforeach; ?>
                <label for="star-filter">Bintang hotel</label>
                <select id="star-filter" name="stars"><option value="">Semua</option>
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <option value="<?= $star ?>"<?= $stars === (string) $star ? ' selected' : '' ?>><?= $star ?> bintang</option>
                    <?php endfor; ?>
                </select><button class="btn outline" type="submit">Terapkan</button>
            </form>
        </div>
        <?php if ($hotels): ?>
            <div class="grid"><?php foreach ($hotels as $hotel) { hotelCard($hotel, $searchError ? null : $stay); } ?></div>
        <?php else: ?>
            <div class="empty"><h2>Belum ada hotel yang cocok</h2>
                <?php if ($stars !== ''): ?>
                    <p class="muted">Coba tampilkan hotel dari semua kategori bintang.</p>
                    <a class="btn outline" href="<?= h(url('hotel', ['city' => $city] + $stay)) ?>">Tampilkan semua</a>
                <?php else: ?>
                    <p class="muted">Katalog pemesanan Travelink saat ini tersedia di Surabaya.</p>
                    <a class="btn outline" href="<?= h(url('hotel', ['city' => CITY] + $stay)) ?>">Lihat hotel di Surabaya</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>
<?php elseif ($page === 'detail'): ?>
    <section class="wrap page">
        <a class="crumb" href="<?= h(url('hotel', ['city' => $hotel['city']] + $stay)) ?>">Kembali ke daftar hotel</a>
        <div class="intro"><h1><?= h($hotel['name']) ?></h1>
            <p class="eyebrow"><?= icon('pin') ?> <?= h($hotel['area']) ?>, <?= h($hotel['city']) ?>
                <span class="stars" aria-label="Hotel bintang <?= h($hotel['stars']) ?>">★ <?= h($hotel['stars']) ?></span>
            </p>
        </div>
        <div class="detail-layout">
            <div>
                <div class="gallery-frame"><?php photo($gallery === 1 ? (int) $hotel['photo'] : ((int) $hotel['photo'] + 1) % 4, $gallery === 2 && $hotel['slug'] === 'pt'); ?></div>
                <div class="gallery-controls">
                    <a class="btn outline" href="<?= h(url('detail', ['id' => $hotel['slug'], 'foto' => $gallery === 1 ? 2 : 1] + $stay)) ?>">
                        <?= $gallery === 1 ? 'Foto berikutnya' : 'Foto sebelumnya' ?>
                    </a>
                    <span class="small muted"><?= $gallery ?> dari 2</span>
                </div>
                <p class="muted"><?= h($hotel['description']) ?></p>
                <ul class="amenities" aria-label="Fasilitas hotel">
                    <?php foreach (json_decode($hotel['amenities'], true) ?? [] as $item): ?><li><?= h($item) ?></li><?php endforeach; ?>
                </ul>
            </div>
            <section class="panel" aria-labelledby="rooms-title">
                <h2 id="rooms-title">Pilih tipe kamar</h2>
                <?php searchForm('detail', $hotel['city'], $stay, $searchError, $hotel['slug']); ?>
                <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
                <ul class="room-list">
                    <?php foreach ($hotel['rooms'] as $room): ?>
                        <?php
                        $available = ($room['free'] ?? 0) > 0;
                        $roomStatus = $searchError ? 'Periksa tanggal menginap' : ((int) $stay['guests'] > $room['capacity']
                            ? 'Kapasitas kurang' : ($available ? $room['free'] . ' kamar tersedia' : 'Kamar habis'));
                        ?>
                        <li class="room">
                            <div><h3><?= h($room['name']) ?></h3><p class="muted small">Maks. <?= h($room['capacity']) ?> tamu</p>
                                <span class="tag<?= $available ? '' : ' cancelled' ?>"><?= h($roomStatus) ?></span>
                            </div>
                            <div class="room-rate"><strong><?= rupiah($room['nightly_rate']) ?></strong> <span class="small muted">/ malam</span></div>
                            <form method="post" action="<?= h(url('detail', ['id' => $hotel['slug']])) ?>">
                                <?= csrfField() ?>
                                <?php foreach ($stay as $name => $value): ?><input type="hidden" name="<?= h($name) ?>" value="<?= h($value) ?>"><?php endforeach; ?>
                                <input type="hidden" name="room_type_id" value="<?= h($room['id']) ?>">
                                <button class="btn" type="submit" aria-label="Pesan <?= h($room['name']) ?>"<?= $available ? '' : ' disabled' ?>>Pesan</button>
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
