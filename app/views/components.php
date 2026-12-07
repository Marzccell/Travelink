<?php
declare(strict_types=1);

function icon(string $name): string
{
    $paths = [
        'back' => '<path d="m10 5-7 7 7 7M3 12h18"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5m11 11L19 19m0-14-1.5 1.5m-11 11L5 19"/>',
        'moon' => '<path d="M20.8 14.5A9 9 0 0 1 9.5 3.2a9 9 0 1 0 11.3 11.3Z"/>',
        'brand' => '<path d="m3 18 6.3-11 4.1 7.1 2.6-4.5L21 18Z"/><path d="M3 18h18"/>',
        'pin' => '<path d="M20 10c0 5-8 11-8 11S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'search' => '<circle cx="10.7" cy="10.7" r="5.7"/><path d="m15 15 4.5 4.5"/>',
        'bed' => '<path d="M3 18v-7m18 7v-5a2 2 0 0 0-2-2H3m0 5h18M6 11V8h5v3m3 0V8h4v3"/>',
        'card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-14 5h4"/>',
        'ticket' => '<path d="M4 5h16v4a3 3 0 0 0 0 6v4H4v-4a3 3 0 0 0 0-6Z"/><path d="M13 8v2m0 4v2"/>',
    ];
    return '<svg class="icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">' . $paths[$name] . '</svg>';
}

function brand(string $target = 'beranda'): void
{
    ?>
    <a class="brand" href="<?= h(url($target)) ?>"><span class="icon-box"><?= icon('brand') ?></span>Travelink</a>
    <?php
}

function navLink(string $target, string $label, bool $active, ?string $icon = null): void
{
    ?>
    <a class="nav-link" href="<?= h(url($target)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= $icon ? icon($icon) : '' ?><?= e($label) ?></a>
    <?php
}

function searchForm(string $page, string $city, array $stay, ?string $error = null, string $slug = '', string $stars = ''): void
{
    ?>
    <form class="search" data-hotel="<?= h($slug) ?>" method="get">
        <input type="hidden" name="page" value="<?= h($page) ?>">
        <?php if ($slug): ?>
            <input type="hidden" name="id" value="<?= h($slug) ?>">
        <?php else: ?>
            <input type="hidden" name="city" value="<?= h($city) ?>">
            <?php if ($stars !== ''): ?><input type="hidden" name="stars" value="<?= h($stars) ?>"><?php endif; ?>
        <?php endif; ?>
        <div class="search-fields">
            <?php if (!$slug): ?>
                <div class="field location"><span class="field-label"><?= e('Lokasi') ?></span>
                    <div class="place-field"><?= icon('pin') ?><span><?= h($city) ?></span></div>
                </div>
            <?php endif; ?>
            <div class="field"><label for="check-in">Check-in</label>
                <input id="check-in" type="date" name="check_in" min="<?= today() ?>" value="<?= h($stay['check_in']) ?>" required>
            </div>
            <div class="field"><label for="check-out">Check-out</label>
                <input id="check-out" type="date" name="check_out" min="<?= shiftDate(today(), 1) ?>" value="<?= h($stay['check_out']) ?>" required>
            </div>
            <div class="field"><label for="guests"><?= e('Tamu') ?></label><select id="guests" name="guests">
                <?php for ($guests = 1; $guests <= 4; $guests++): ?>
                    <option value="<?= $guests ?>"<?= (int) $stay['guests'] === $guests ? ' selected' : '' ?>><?= h(quantity($guests, 'tamu', 'guest', 'guests')) ?></option>
                <?php endfor; ?>
            </select></div>
            <button class="btn" type="submit"><?= $slug ? e('Cek kamar') : icon('search') . ' ' . e('Cari hotel') ?></button>
        </div>
        <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
    </form>
    <?php
}

function photo(int $index, bool $cover = false): void
{
    if ($cover) {
        ?>
        <div class="photo cover"><img src="assets/surabaya-hotel.jpg" alt="<?= e('Ilustrasi halaman hotel dengan kolam renang') ?>"></div>
        <?php
        return;
    }
    $alt = [
        'Ilustrasi kamar dengan ranjang dan interior kayu',
        'Ilustrasi halaman hotel dengan taman dan paviliun',
        'Ilustrasi lounge hotel dengan kursi rotan',
        'Ilustrasi kamar menghadap pesisir',
    ];
    ?>
    <div class="photo<?= $index % 2 ? ' right' : '' ?><?= $index > 1 ? ' bottom' : '' ?>">
        <img src="assets/hotel-gallery.jpg" alt="<?= e($alt[$index]) ?>" loading="lazy">
    </div>
    <?php
}

function hotelDescription(array $hotel): string
{
    return $hotel['description'] === 'Hotel contoh di ' . $hotel['city'] . ' untuk simulasi reservasi Travelink.'
        ? t('Hotel contoh di %s untuk simulasi reservasi Travelink.', $hotel['city'])
        : t($hotel['description']);
}

function hotelCard(array $hotel, ?array $stay = null): void
{
    $available = array_filter($hotel['rooms'], static fn ($room) => ($room['free'] ?? 0) > 0);
    $bookable = array_filter($hotel['rooms'], static fn ($room) => $room['inventory'] > 0);
    $rates = array_column($available ?: $bookable ?: $hotel['rooms'], 'nightly_rate');
    $caption = $stay === null ? hotelDescription($hotel)
        : ($available ? implode(' · ', array_map('t', array_column($available, 'name'))) : t('Tidak ada kamar untuk pilihan ini'));
    ?>
    <a class="card" href="<?= h(url('detail', ['id' => $hotel['slug']] + ($stay ?? []))) ?>">
        <?php photo((int) $hotel['photo']); ?>
        <div class="card-content">
            <div class="card-meta"><span><?= e($hotel['area']) ?>, <?= h($hotel['city']) ?></span>
                <span class="stars" aria-label="<?= e('Hotel bintang %d', $hotel['stars']) ?>">★ <?= h($hotel['stars']) ?></span>
            </div>
            <h3><?= h($hotel['name']) ?></h3><p class="muted small"><?= h($caption) ?></p>
            <div class="card-rate">
                <?php if (str_starts_with($hotel['slug'], 'demo-')): ?><span class="tag"><?= e('Hotel demo') ?></span><?php endif; ?>
                <?php if ($rates): ?><span class="small muted"><?= e('Mulai') ?> <strong><?= rupiah(min($rates)) ?></strong> <?= e('/ malam') ?></span><?php endif; ?>
                <?php if ($stay !== null && !$available): ?><span class="tag cancelled"><?= e('Kamar tidak tersedia') ?></span><?php endif; ?>
            </div>
        </div>
    </a>
    <?php
}

function statusTag(string $status): string
{
    $class = match ($status) { COMPLETED => ' done', CANCELLED => ' cancelled', default => '' };
    return '<span class="tag' . $class . '">' . e($status) . '</span>';
}

function summaryRow(string $label, string|int $value, string $style = ''): void
{
    ?>
    <div class="summary-row<?= $style === 'total' ? ' total' : '' ?>">
        <dt><?= e($label) ?></dt><dd><?= $style === 'status' ? statusTag($value) : h($value) ?></dd>
    </div>
    <?php
}

function bookingInfo(array $booking): void
{
    $nights = nightCount($booking['check_in'], $booking['check_out']);
    ?>
    <div class="panel"><dl class="summary-list">
        <?php
        summaryRow('Status', $booking['status'], 'status');
        summaryRow('Hotel', $booking['hotel_name']);
        summaryRow('Kamar', t($booking['room_name']));
        summaryRow('Check-in', dateText($booking['check_in']));
        summaryRow('Check-out', dateText($booking['check_out']));
        summaryRow('Tamu', quantity($booking['guests'], 'tamu', 'guest', 'guests'));
        summaryRow(quantity($nights, 'malam', 'night', 'nights') . ' × ' . rupiah($booking['nightly_rate']), rupiah($nights * $booking['nightly_rate']));
        if ($booking['arrival']) {
            summaryRow('Jam kedatangan', substr($booking['arrival'], 0, 5) . ' ' . t('waktu setempat'));
        }
        if ($booking['discount'] > 0) {
            summaryRow(t('Diskon %s', $booking['discount_code']), '−' . rupiah($booking['discount']));
        }
        summaryRow('Pembayaran', t('Bayar di hotel'));
        summaryRow('Total', rupiah($booking['total']), 'total');
        ?>
    </dl></div>
    <?php
}

function cancellationPanel(string $page, array $booking): void
{
    $parameters = ['code' => $booking['code']];
    if (input($_GET, 'confirm') !== 'batalkan') {
        ?>
        <div class="admin-actions">
            <a class="btn outline danger-link" href="<?= h(url($page, $parameters + ['confirm' => 'batalkan'])) ?>#pembatalan"><?= e('Batalkan pesanan') ?></a>
        </div>
        <?php
        return;
    }
    ?>
    <div class="panel cancel-panel" id="pembatalan">
        <h2><?= e('Batalkan reservasi ini?') ?></h2>
        <p class="muted"><?= e('Unit akan kembali tersedia untuk tanggal tersebut.') ?></p>
        <form class="admin-actions" method="post" action="<?= h(url($page, $parameters)) ?>">
            <?= csrfField() ?>
            <a class="btn outline" href="<?= h(url($page, $parameters)) ?>"><?= e('Pertahankan reservasi') ?></a>
            <button class="btn danger" type="submit" name="status" value="<?= CANCELLED ?>"><?= e('Ya, batalkan reservasi') ?></button>
        </form>
    </div>
    <?php
}

function destinationLandscape(array $palette, string $name): void
{
    [$sky, $sun, $ridge, $hill, $water] = $palette;
    $seed = crc32($name);
    $sunX = 73 + $seed % 24;
    $peak = 22 + ($seed >> 6) % 15;
    $shore = 48 + ($seed >> 13) % 9;
    ?>
    <svg viewBox="0 0 120 72" preserveAspectRatio="xMidYMid slice" aria-hidden="true" focusable="false">
        <rect width="120" height="72" fill="<?= h($sky) ?>"/>
        <circle cx="<?= $sunX ?>" cy="15" r="7" fill="<?= h($sun) ?>"/>
        <path d="M0 49L25 <?= $peak ?>L46 40L71 <?= $peak + 6 ?>L120 53V72H0Z" fill="<?= h($ridge) ?>"/>
        <path d="M0 66L27 <?= $shore ?>L54 57L86 <?= $shore - 6 ?>L120 56V72H0Z" fill="<?= h($hill) ?>"/>
        <path d="M0 62H120V72H0Z" fill="<?= h($water) ?>"/>
        <path d="M0 65H120M19 68H72" fill="none" stroke="#fff" stroke-opacity=".35" stroke-width=".5"/>
    </svg>
    <?php
}
