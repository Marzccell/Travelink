<?php if ($page === 'admin'): ?>
    <section class="wrap page">
        <div class="intro"><div class="eyebrow"><?= e('Dashboard admin') ?></div><h1><?= e('Reservasi') ?></h1></div>
        <div class="stats">
            <?php foreach ($stats as $label => $count): ?>
                <div class="panel stat"><strong><?= h($count) ?></strong><span class="muted"><?= e($label) ?></span></div>
            <?php endforeach; ?>
        </div>
        <form class="admin-filters" method="get">
            <input type="hidden" name="page" value="admin">
            <div class="field"><label for="booking-search"><?= e('Kode atau nama customer') ?></label>
                <input type="search" id="booking-search" name="q" placeholder="<?= e('Contoh TLK-3H8P1') ?>" value="<?= h($filters['q']) ?>">
            </div>
            <div class="field"><label for="filter-date"><?= e('Tanggal inap') ?></label><input type="date" id="filter-date" name="date" value="<?= h($filters['date']) ?>"></div>
            <div class="field"><label for="filter-status">Status</label>
                <select id="filter-status" name="status"><option value=""><?= e('Semua status') ?></option>
                    <?php foreach (BOOKING_STATUSES as $status): ?>
                        <option value="<?= h($status) ?>"<?= $filters['status'] === $status ? ' selected' : '' ?>><?= e($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn outline" type="submit"><?= e('Terapkan filter') ?></button>
        </form>
        <div class="table-scroll" tabindex="0" aria-label="<?= e('Tabel reservasi') ?>"><table>
            <thead><tr><th scope="col"><?= e('Reservasi') ?></th><th scope="col"><?= e('Customer') ?></th><th scope="col">Hotel</th>
                <th scope="col"><?= e('Tanggal inap') ?></th><th scope="col"><?= e('Total') ?></th><th scope="col">Status</th>
            </tr></thead>
            <tbody>
                <?php foreach ($bookings as $booking): ?>
                    <tr>
                        <td><strong><?= h($booking['code']) ?></strong><div class="table-actions">
                            <a class="underlink" href="<?= h(url('reservasi', ['code' => $booking['code']])) ?>"><?= e('Kelola') ?></a>
                            <?php if (canChangeStatus($booking, CANCELLED)): ?>
                                <a class="danger-link" href="<?= h(url('reservasi', ['code' => $booking['code'], 'confirm' => 'batalkan'])) ?>#pembatalan"><?= e('Batalkan') ?></a>
                            <?php elseif ($booking['status'] === CONFIRMED): ?>
                                <span class="small muted"><?= e('Lewat batas pembatalan') ?></span>
                            <?php endif; ?>
                        </div></td>
                        <td><?= h($booking['customer_name']) ?></td><td><?= h($booking['hotel_name']) ?></td>
                        <td><?= dateText($booking['check_in']) ?> – <?= dateText($booking['check_out']) ?></td>
                        <td><?= rupiah($booking['total']) ?></td><td><?= statusTag($booking['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$bookings): ?><tr><td colspan="6" class="muted"><?= e('Tidak ada reservasi yang cocok dengan filter.') ?></td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </section>
<?php else: ?>
    <?php $canCancel = canChangeStatus($booking, CANCELLED); $canComplete = canChangeStatus($booking, COMPLETED); ?>
    <section class="wrap narrow page">
        <a class="crumb" href="<?= h(url('admin')) ?>"><?= e('Kembali ke semua reservasi') ?></a>
        <div class="intro"><h1><?= h($booking['code']) ?></h1>
            <p class="muted"><?= h($booking['customer_name']) ?> · <?= h($booking['email']) ?></p>
        </div>
        <?php bookingInfo($booking); ?>
        <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($canCancel): cancellationPanel('reservasi', $booking); endif; ?>
        <?php if ($booking['status'] === CONFIRMED && !($canCancel && input($_GET, 'confirm') === 'batalkan')): ?>
            <form class="admin-actions" method="post" action="<?= h(url('reservasi', ['code' => $booking['code']])) ?>">
                <?= csrfField() ?>
                <button class="btn" type="submit" name="status" value="<?= COMPLETED ?>"<?= $canComplete ? '' : ' disabled' ?>><?= e('Tandai selesai') ?></button>
            </form>
            <p class="muted small"><?= e('Pembatalan tersedia sebelum check-in. Pesanan bisa ditandai selesai mulai tanggal check-out.') ?></p>
        <?php endif; ?>
    </section>
<?php endif; ?>
