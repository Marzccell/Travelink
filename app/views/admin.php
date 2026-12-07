<?php if ($page === 'admin'): ?>
    <section class="wrap page">
        <div class="intro"><div class="eyebrow">Dashboard admin</div><h1>Reservasi</h1></div>
        <div class="stats">
            <?php foreach ($stats as $label => $count): ?>
                <div class="panel stat"><strong><?= h($count) ?></strong><span class="muted"><?= h($label) ?></span></div>
            <?php endforeach; ?>
        </div>
        <form class="admin-filters" method="get">
            <input type="hidden" name="page" value="admin">
            <div class="field"><label for="booking-search">Kode atau nama customer</label>
                <input type="search" id="booking-search" name="q" placeholder="Contoh TLK-3H8P1" value="<?= h($filters['q']) ?>">
            </div>
            <div class="field"><label for="filter-date">Tanggal inap</label><input type="date" id="filter-date" name="date" value="<?= h($filters['date']) ?>"></div>
            <div class="field"><label for="filter-status">Status</label>
                <select id="filter-status" name="status"><option value="">Semua status</option>
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <option<?= $filters['status'] === $status ? ' selected' : '' ?>><?= h($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn outline" type="submit">Terapkan filter</button>
        </form>
        <div class="table-scroll" tabindex="0" aria-label="Tabel reservasi"><table>
            <thead><tr><th scope="col">Kode</th><th scope="col">Customer</th><th scope="col">Hotel</th>
                <th scope="col">Tanggal inap</th><th scope="col">Total</th><th scope="col">Status</th>
            </tr></thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><a class="underlink" href="<?= h(url('reservasi', ['code' => $booking['code']])) ?>"><?= h($booking['code']) ?></a></td>
                        <td><?= h($booking['customer_name']) ?></td><td><?= h($booking['hotel_name']) ?></td>
                        <td><?= dateText($booking['check_in']) ?> – <?= dateText($booking['check_out']) ?></td>
                        <td><?= rupiah($booking['total']) ?></td><td><?= statusTag($booking['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$bookings): ?><tr><td colspan="6" class="muted">Tidak ada reservasi yang cocok dengan filter.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
<?php else: ?>
    <?php $canCancel = canChangeStatus($booking, CANCELLED); $canComplete = canChangeStatus($booking, COMPLETED); ?>
    <section class="wrap narrow page">
        <a class="crumb" href="<?= h(url('admin')) ?>">Kembali ke semua reservasi</a>
        <div class="intro"><h1><?= h($booking['code']) ?></h1>
            <p class="muted"><?= h($booking['customer_name']) ?> · <?= h($booking['email']) ?></p>
        </div>
        <?php bookingInfo($booking); ?>
        <?php if ($error): ?><p class="error" role="alert"><?= h($error) ?></p><?php endif; ?>
        <?php if ($canCancel && input($_GET, 'confirm') === 'batalkan'): ?>
            <div class="panel cancel-panel">
                <h2>Batalkan reservasi ini?</h2><p class="muted">Unit akan kembali tersedia untuk tanggal tersebut.</p>
                <form class="admin-actions" method="post" action="<?= h(url('reservasi', ['code' => $booking['code']])) ?>">
                    <?= csrfField() ?>
                    <a class="btn outline" href="<?= h(url('reservasi', ['code' => $booking['code']])) ?>">Kembali</a>
                    <button class="btn danger" type="submit" name="status" value="<?= CANCELLED ?>">Batalkan pesanan</button>
                </form>
            </div>
        <?php elseif ($booking['status'] === CONFIRMED): ?>
            <form class="admin-actions" method="post" action="<?= h(url('reservasi', ['code' => $booking['code']])) ?>">
                <?= csrfField() ?>
                <?php if ($canCancel): ?>
                    <a class="btn outline" href="<?= h(url('reservasi', ['code' => $booking['code'], 'confirm' => 'batalkan'])) ?>">Batalkan pesanan</a>
                <?php endif; ?>
                <button class="btn" type="submit" name="status" value="<?= COMPLETED ?>"<?= $canComplete ? '' : ' disabled' ?>>Tandai selesai</button>
            </form>
            <p class="muted small">Pembatalan tersedia sebelum check-in. Pesanan bisa ditandai selesai mulai tanggal check-out.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>
