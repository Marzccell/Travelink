<?php
declare(strict_types=1);

function icon(string $name): string
{
    $paths = [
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
    <a class="nav-link" href="<?= h(url($target)) ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= $icon ? icon($icon) : '' ?><?= h($label) ?></a>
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
                <div class="field location"><span class="field-label">Lokasi</span>
                    <div class="place-field"><?= icon('pin') ?><span><?= h($city) ?></span></div>
                </div>
            <?php endif; ?>
            <div class="field"><label for="check-in">Check-in</label>
                <input id="check-in" type="date" name="check_in" min="<?= today() ?>" value="<?= h($stay['check_in']) ?>" required>
            </div>
            <div class="field"><label for="check-out">Check-out</label>
                <input id="check-out" type="date" name="check_out" min="<?= shiftDate(today(), 1) ?>" value="<?= h($stay['check_out']) ?>" required>
            </div>
            <div class="field"><label for="guests">Tamu</label><select id="guests" name="guests">
                <?php for ($guests = 1; $guests <= 4; $guests++): ?>
                    <option value="<?= $guests ?>"<?= (int) $stay['guests'] === $guests ? ' selected' : '' ?>><?= $guests ?> tamu</option>
                <?php endfor; ?>
            </select></div>
            <button class="btn" type="submit"><?= $slug ? 'Cek kamar' : icon('search') . ' Cari hotel' ?></button>
        </div>
        <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
    </form>
    <?php
}

function photo(int $index, bool $cover = false): void
{
    if ($cover) {
        ?>
        <div class="photo cover"><img src="assets/surabaya-hotel.jpg" alt="Ilustrasi halaman hotel dengan kolam renang"></div>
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
        <img src="assets/hotel-gallery.jpg" alt="<?= h($alt[$index]) ?>" loading="lazy">
    </div>
    <?php
}

function hotelCard(array $hotel, ?array $stay = null): void
{
    $available = array_filter($hotel['rooms'], static fn ($room) => ($room['free'] ?? 0) > 0);
    $bookable = array_filter($hotel['rooms'], static fn ($room) => $room['inventory'] > 0);
    $rates = array_column($available ?: $bookable ?: $hotel['rooms'], 'nightly_rate');
    $caption = $stay === null ? $hotel['description']
        : ($available ? implode(' · ', array_column($available, 'name')) : 'Tidak ada kamar untuk pilihan ini');
    ?>
    <a class="card" href="<?= h(url('detail', ['id' => $hotel['slug']] + ($stay ?? []))) ?>">
        <?php photo((int) $hotel['photo']); ?>
        <div class="card-content">
            <div class="card-meta"><span><?= h($hotel['area']) ?>, <?= h($hotel['city']) ?></span>
                <span class="stars" aria-label="Hotel bintang <?= h($hotel['stars']) ?>">★ <?= h($hotel['stars']) ?></span>
            </div>
            <h3><?= h($hotel['name']) ?></h3><p class="muted small"><?= h($caption) ?></p>
            <div class="card-rate">
                <?php if (str_starts_with($hotel['slug'], 'demo-')): ?><span class="tag">Hotel demo</span><?php endif; ?>
                <?php if ($rates): ?><span class="small muted">Mulai <strong><?= rupiah(min($rates)) ?></strong> / malam</span><?php endif; ?>
                <?php if ($stay !== null && !$available): ?><span class="tag cancelled">Kamar tidak tersedia</span><?php endif; ?>
            </div>
        </div>
    </a>
    <?php
}

function statusTag(string $status): string
{
    $class = match ($status) { COMPLETED => ' done', CANCELLED => ' cancelled', default => '' };
    return '<span class="tag' . $class . '">' . h($status) . '</span>';
}

function summaryRow(string $label, string|int $value, string $style = ''): void
{
    ?>
    <div class="summary-row<?= $style === 'total' ? ' total' : '' ?>">
        <dt><?= h($label) ?></dt><dd><?= $style === 'status' ? statusTag($value) : h($value) ?></dd>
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
        summaryRow('Kamar', $booking['room_name']);
        summaryRow('Check-in', dateText($booking['check_in']));
        summaryRow('Check-out', dateText($booking['check_out']));
        summaryRow('Tamu', $booking['guests'] . ' tamu');
        summaryRow($nights . ' malam × ' . rupiah($booking['nightly_rate']), rupiah($nights * $booking['nightly_rate']));
        if ($booking['arrival']) {
            summaryRow('Jam kedatangan', substr($booking['arrival'], 0, 5) . ' waktu setempat');
        }
        if ($booking['discount'] > 0) {
            summaryRow('Diskon ' . $booking['discount_code'], '−' . rupiah($booking['discount']));
        }
        summaryRow('Pembayaran', 'Bayar di hotel');
        summaryRow('Total', rupiah($booking['total']), 'total');
        ?>
    </dl></div>
    <?php
}
