<?php if (in_array($page, ['masuk', 'daftar'], true)): ?>
    <?php $register = $page === 'daftar'; ?>
    <section class="wrap page auth-layout">
        <div class="panel">
            <h1><?= e($register ? 'Daftar' : 'Masuk') ?></h1>
            <?php if ($pending && $pendingRoom): ?>
                <div class="booking-note"><strong><?= e('Pilihan kamarmu tersimpan') ?></strong>
                    <div class="small"><?= e($pendingRoom['name']) ?> · <?= h($pendingRoom['hotel_name']) ?><br>
                        <?= dateText($pending['check_in']) ?> – <?= dateText($pending['check_out']) ?>
                    </div>
                </div>
            <?php endif; ?>
            <form class="stack" method="post" action="<?= h(url($page)) ?>">
                <?= csrfField() ?>
                <?php if ($register): ?>
                    <div class="field"><label for="name"><?= e('Nama lengkap') ?></label>
                        <input id="name" name="name" autocomplete="name" maxlength="80" value="<?= h(input($_POST, 'name')) ?>" required>
                    </div>
                <?php endif; ?>
                <div class="field"><label for="email">Email</label>
                    <input id="email" name="email" type="email" autocomplete="email" maxlength="160"
                        value="<?= h(input($_POST, 'email', input($_GET, 'email'))) ?>" required>
                </div>
                <div class="field"><label for="password"><?= e('Kata sandi') ?></label>
                    <input id="password" name="password" type="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" minlength="6" required>
                </div>
                <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
                <button class="btn" type="submit"><?= e($register ? 'Buat akun' : 'Masuk') ?></button>
            </form>
            <p><?php if ($register): ?><?= e('Sudah punya akun?') ?> <a class="underlink" href="<?= h(url('masuk')) ?>"><?= e('Masuk') ?></a>
                <?php else: ?><?= e('Belum punya akun?') ?> <a class="underlink" href="<?= h(url('daftar')) ?>"><?= e('Daftar') ?></a><?php endif; ?>
            </p>
        </div>
        <aside class="panel auth-aside">
            <h2><?= e('Akun demo') ?></h2><p class="muted"><?= e('Gunakan akun contoh untuk mencoba reservasi atau membuka dashboard admin.') ?></p>
            <dl class="summary-list">
                <?php summaryRow('Customer', 'rania@contoh.id / demo123'); ?>
                <?php summaryRow('Admin', 'admin@travelink.id / admin123'); ?>
            </dl>
        </aside>
    </section>
<?php elseif ($page === 'ringkasan'): ?>
    <section class="wrap page">
        <a class="crumb" href="<?= h(url('detail', ['id' => $room['slug'], 'check_in' => $draft['check_in'], 'check_out' => $draft['check_out'], 'guests' => $draft['guests']])) ?>"><?= e('Kembali ke pilihan kamar') ?></a>
        <div class="intro"><h1><?= e('Ringkasan pesanan') ?></h1><p class="muted"><?= e('Periksa detail menginap sebelum mengonfirmasi reservasi.') ?></p></div>
        <form id="checkout-form" class="checkout-layout" method="post" action="<?= h(url('ringkasan')) ?>">
            <?= csrfField() ?>
            <input type="hidden" name="draft_key" value="<?= h($draft['key']) ?>">
            <section class="panel">
                <h2><?= h($room['hotel_name']) ?></h2><p class="muted"><?= e($room['name']) ?> · <?= h(quantity((int) $draft['guests'], 'tamu', 'guest', 'guests')) ?></p>
                <dl class="summary-list">
                    <?php
                    summaryRow('Check-in', dateText($draft['check_in']));
                    summaryRow('Check-out', dateText($draft['check_out']));
                    summaryRow('Durasi menginap', quantity($cost['nights'], 'malam', 'night', 'nights'));
                    summaryRow('Pembayaran', t('Bayar di hotel'));
                    ?>
                </dl>
                <div class="stack">
                    <div class="field"><label for="arrival"><?= e('Jam kedatangan (waktu setempat)') ?></label><select id="arrival" name="arrival">
                        <option value=""><?= e('Belum ditentukan') ?></option>
                        <?php foreach (arrivalTimes() as $time): ?>
                            <option value="<?= h($time) ?>"<?= $draft['arrival'] === $time ? ' selected' : '' ?>><?= h($time) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                    <div class="field"><label for="discount"><?= e('Diskon') ?></label><select id="discount" name="discount_code">
                        <?php foreach (['' => 'Tanpa diskon'] + discountsFor($room, $draft) as $discount => $label): ?>
                            <?php $optionCost = quote($room, array_replace($draft, ['discount_code' => $discount])); ?>
                            <option value="<?= h($discount) ?>"<?= $draft['discount_code'] === $discount ? ' selected' : '' ?>
                                data-total="<?= h(rupiah($optionCost['total'])) ?>"
                                data-discount="<?= $optionCost['discount'] > 0 ? h('−' . rupiah($optionCost['discount'])) : '' ?>"
                                data-discount-label="<?= h(t('Potongan %s', $discount)) ?>"><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select></div>
                    <button class="btn outline" type="submit" name="intent" value="update"><?= e('Perbarui ringkasan') ?></button>
                </div>
            </section>
            <section class="panel">
                <h2><?= e('Rincian harga') ?></h2>
                <dl class="summary-list">
                    <?php
                    summaryRow('Tarif per malam', rupiah($room['nightly_rate']));
                    summaryRow('Subtotal · ' . quantity($cost['nights'], 'malam', 'night', 'nights'), rupiah($cost['subtotal']));
                    ?>
                    <div id="checkout-discount" class="summary-row"<?= $cost['discount'] > 0 ? '' : ' hidden' ?>>
                        <dt><?= h(t('Potongan %s', $draft['discount_code'])) ?></dt><dd><?= h('−' . rupiah($cost['discount'])) ?></dd>
                    </div>
                    <div class="summary-row total">
                        <dt><?= e('Total') ?></dt><dd id="checkout-total" aria-live="polite"><?= h(rupiah($cost['total'])) ?></dd>
                    </div>
                </dl>
                <?php if ($error || !$canBook): ?>
                    <p class="error" role="alert"><?= e($error ?? stayError($draft) ?? 'Kamar ini sudah tidak tersedia. Pilih kamar atau tanggal lain.') ?></p>
                <?php endif; ?>
                <button class="btn checkout-button" type="submit" name="intent" value="confirm"<?= $canBook ? '' : ' disabled' ?>><?= e('Konfirmasi pesanan') ?></button>
                <button class="btn outline checkout-button" type="submit" name="intent" value="discard"><?= e('Batalkan checkout') ?></button>
            </section>
        </form>
    </section>
<?php elseif ($page === 'pesanan'): ?>
    <section class="wrap page narrow">
        <div class="intro"><h1><?= e('Pesanan Saya') ?></h1><p class="muted"><?= e('Lihat kode, tanggal menginap, dan status reservasimu.') ?></p></div>
        <?php if ($bookings): ?>
            <div class="orders">
                <?php foreach ($bookings as $booking): ?>
                    <a class="card order" href="<?= h(url('pesanan-detail', ['code' => $booking['code']])) ?>">
                        <div><span class="muted small"><?= h($booking['code']) ?></span><h3><?= h($booking['hotel_name']) ?></h3>
                            <p class="muted small"><?= dateText($booking['check_in']) ?> – <?= dateText($booking['check_out']) ?></p>
                        </div>
                        <div class="order-price"><?= statusTag($booking['status']) ?><div><strong><?= rupiah($booking['total']) ?></strong></div></div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty"><h2><?= e('Belum ada reservasi') ?></h2><p class="muted"><?= e('Pesanan yang kamu konfirmasi akan muncul di sini.') ?></p>
                <a class="btn" href="<?= h(destinationUrl()) ?>"><?= e('Jelajahi Destinasi') ?></a>
            </div>
        <?php endif; ?>
    </section>
<?php else: ?>
    <?php $confirmed = $page === 'konfirmasi' && $booking['status'] === CONFIRMED; ?>
    <section class="wrap page narrow">
        <a class="crumb" href="<?= h(url('pesanan')) ?>"><?= e('Kembali ke Pesanan Saya') ?></a>
        <div class="intro">
            <h1><?= e($confirmed ? 'Pesanan terkonfirmasi' : 'Detail pesanan') ?></h1>
            <p class="muted"><?= e($confirmed ? 'Simpan kode ini untuk check-in di hotel.' : 'Kode reservasi') ?></p>
            <strong class="reservation-code"><?= h($booking['code']) ?></strong>
        </div>
        <?php bookingInfo($booking); ?>
        <?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if ($page === 'pesanan-detail' && canChangeStatus($booking, CANCELLED)): cancellationPanel($page, $booking); endif; ?>
        <?php if ($confirmed): ?>
            <div class="admin-actions">
                <a class="btn" href="<?= h(url('pesanan-detail', ['code' => $booking['code']])) ?>"><?= e('Kelola pesanan') ?></a>
                <a class="btn outline" href="<?= h(url('pesanan')) ?>"><?= e('Lihat Pesanan Saya') ?></a>
            </div>
        <?php endif; ?>
    </section>
<?php endif; ?>
